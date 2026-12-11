import os
import copy
import time
import numpy as np
import pandas as pd
import matplotlib.pyplot as plt
import seaborn as sns
import torch
from torch.utils.data import Dataset, DataLoader
from transformers import AutoTokenizer, AutoModelForSequenceClassification, AutoConfig
from torch.optim import AdamW
from sklearn.base import BaseEstimator, ClassifierMixin
from sklearn.model_selection import train_test_split, GridSearchCV, PredefinedSplit
from sklearn.metrics import accuracy_score, f1_score, classification_report, confusion_matrix
from google.colab import drive

# ==============================================================================
# 1. MOUNT DRIVE & SETUP PATH LAPORAN BAB 4
# ==============================================================================
drive.mount('/content/drive', force_remount=True)

INPUT_CLEAN_PATH = "/content/drive/MyDrive/Laporan TA/data_beasiswa_clean.csv"
OUTPUT_TABLE_PATH = "/content/drive/MyDrive/Laporan TA/tabel_grid_search_96_kombinasi_bab4.csv"
BEST_MODEL_DIR = "/content/drive/MyDrive/Laporan TA/best_indobert_base_96_gridsearch"
PLOT_LOSS_PATH = "/content/drive/MyDrive/Laporan TA/grafik_loss_best_gridsearch.png"

df = pd.read_csv(INPUT_CLEAN_PATH).dropna(subset=['text_clean', 'kategori']).reset_index(drop=True)
label_map = {"Beasiswa Prestasi": 0, "Beasiswa Ekonomi": 1}
df['label'] = df['kategori'].map(label_map)

# Stratified Split 80:20 (Random State 42 agar replikabel)
train_texts, val_texts, train_labels, val_labels = train_test_split(
    df['text_clean'].tolist(),
    df['label'].tolist(),
    test_size=0.2,
    random_state=42,
    stratify=df['label']
)

MODEL_NAME = "indobenchmark/indobert-base-p1"
tokenizer = AutoTokenizer.from_pretrained(MODEL_NAME)

print(f"[i] Dataset Terbagi: {len(train_texts)} Latih, {len(val_texts)} Validasi/Uji.")

# ==============================================================================
# 2. DATASET PYTORCH DINAMIS (MENDUKUNG MAX_LENGTH SEBAGAI PARAMETER TUNING)
# ==============================================================================
class ScholarshipDataset(Dataset):
    def __init__(self, texts, labels=None, max_len=512):
        self.encodings = tokenizer(
            list(texts),
            truncation=True,
            padding=True,
            max_length=max_len,
            return_tensors="pt"
        )
        self.labels = labels

    def __len__(self):
        return len(self.encodings['input_ids'])

    def __getitem__(self, idx):
        item = {key: val[idx] for key, val in self.encodings.items()}
        if self.labels is not None:
            item['label'] = torch.tensor(self.labels[idx], dtype=torch.long)
        return item

# ==============================================================================
# 3. ESTIMATOR INDOBERT DENGAN LOGGING LENGKAP & OPTIMASI VRAM GPU
# ==============================================================================
class IndoBERTClassifier(BaseEstimator, ClassifierMixin):
    def __init__(self, learning_rate=2e-5, max_length=512, dropout_rate=0.1,
                 weight_decay=0.01, epochs=100, patience=5, batch_size=8, random_state=42):
        self.learning_rate = learning_rate
        self.max_length = max_length
        self.dropout_rate = dropout_rate
        self.weight_decay = weight_decay
        self.epochs = epochs
        self.patience = patience
        self.batch_size = batch_size
        self.random_state = random_state

    def fit(self, X, y):
        torch.manual_seed(self.random_state)
        self.device = torch.device("cuda" if torch.cuda.is_available() else "cpu")

        # Inisialisasi Arsitektur
        config = AutoConfig.from_pretrained(
            MODEL_NAME,
            num_labels=2,
            hidden_dropout_prob=self.dropout_rate,
            attention_probs_dropout_prob=self.dropout_rate
        )
        self.model = AutoModelForSequenceClassification.from_pretrained(MODEL_NAME, config=config).to(self.device)

        # Split data latih internal vs validasi internal untuk pemantauan early stopping
        t_texts, v_texts, t_labels, v_labels = train_test_split(
            list(X), list(y), test_size=0.2, random_state=self.random_state, stratify=list(y)
        )

        train_loader = DataLoader(ScholarshipDataset(t_texts, t_labels, max_len=self.max_length), batch_size=self.batch_size, shuffle=True)
        val_loader = DataLoader(ScholarshipDataset(v_texts, v_labels, max_len=self.max_length), batch_size=self.batch_size, shuffle=False)

        optimizer = AdamW(self.model.parameters(), lr=self.learning_rate, weight_decay=self.weight_decay)

        best_val_loss = float('inf')
        patience_counter = 0
        self.best_model_weights_ = None
        self.best_epoch_ = 0
        self.final_train_loss_ = 0.0
        self.final_val_loss_ = 0.0

        self.history_ = {
            'epoch': [], 'train_loss': [], 'val_loss': [],
            'train_acc': [], 'val_acc': []
        }

        for epoch in range(1, self.epochs + 1):
            # Fase Latih
            self.model.train()
            total_train_loss = 0.0
            train_preds, train_targets = [], []
            for batch in train_loader:
                optimizer.zero_grad()
                input_ids = batch['input_ids'].to(self.device)
                attention_mask = batch['attention_mask'].to(self.device)
                labels = batch['label'].to(self.device)

                outputs = self.model(input_ids=input_ids, attention_mask=attention_mask, labels=labels)
                loss = outputs.loss
                loss.backward()
                optimizer.step()

                total_train_loss += loss.item()
                preds = torch.argmax(outputs.logits, dim=1).detach().cpu().numpy()
                train_preds.extend(preds)
                train_targets.extend(labels.cpu().numpy())

            avg_train_loss = total_train_loss / len(train_loader)
            train_acc = accuracy_score(train_targets, train_preds)

            # Fase Validasi
            self.model.eval()
            total_val_loss = 0.0
            val_preds, val_targets = [], []
            with torch.no_grad():
                for batch in val_loader:
                    input_ids = batch['input_ids'].to(self.device)
                    attention_mask = batch['attention_mask'].to(self.device)
                    labels = batch['label'].to(self.device)

                    outputs = self.model(input_ids=input_ids, attention_mask=attention_mask, labels=labels)
                    total_val_loss += outputs.loss.item()
                    preds = torch.argmax(outputs.logits, dim=1).cpu().numpy()
                    val_preds.extend(preds)
                    val_targets.extend(labels.cpu().numpy())

            avg_val_loss = total_val_loss / len(val_loader)
            val_acc = accuracy_score(val_targets, val_preds)

            # Simpan log
            self.history_['epoch'].append(epoch)
            self.history_['train_loss'].append(avg_train_loss)
            self.history_['val_loss'].append(avg_val_loss)
            self.history_['train_acc'].append(train_acc)
            self.history_['val_acc'].append(val_acc)

            # Early Stopping Check (Patience = 5)
            if avg_val_loss < best_val_loss:
                best_val_loss = avg_val_loss
                self.best_epoch_ = epoch
                self.best_model_weights_ = copy.deepcopy(self.model.state_dict())
                self.final_train_loss_ = avg_train_loss
                self.final_val_loss_ = avg_val_loss
                patience_counter = 0
            else:
                patience_counter += 1

            if patience_counter >= self.patience:
                break

        # Kembalikan bobot terbaik sebelum return
        if self.best_model_weights_ is not None:
            self.model.load_state_dict(self.best_model_weights_)

        # Bersihkan memory cache GPU agar tidak leak antar-kombinasi
        del optimizer
        torch.cuda.empty_cache()

        return self

    def predict(self, X):
        self.model.eval()
        loader = DataLoader(ScholarshipDataset(list(X), max_len=self.max_length), batch_size=self.batch_size, shuffle=False)
        preds = []
        with torch.no_grad():
            for batch in loader:
                input_ids = batch['input_ids'].to(self.device)
                attention_mask = batch['attention_mask'].to(self.device)
                outputs = self.model(input_ids=input_ids, attention_mask=attention_mask)
                preds.extend(torch.argmax(outputs.logits, dim=1).cpu().numpy())
        return np.array(preds)

# ==============================================================================
# 4. EKSEKUSI 96 KOMBINASI LENGKAP VIA GRIDSEARCHCV
# ==============================================================================
X_combined = np.array(train_texts + val_texts)
y_combined = np.array(train_labels + val_labels)

# Isolasi train fold (-1) dan validation fold (0)
split_indices = [-1] * len(train_texts) + [0] * len(val_texts)
custom_cv = PredefinedSplit(test_fold=split_indices)

param_grid = {
    'learning_rate': [0.001, 0.0005, 5e-5, 2e-5],      # 4 nilai
    'max_length': [512],
    'dropout_rate': [0.1, 0.2, 0.3],                    # 3 nilai
    'weight_decay': [0.001, 0.01, 0.05, 0.1]            # 4 nilai
}

print("\n" + "="*85)
print("MEMULAI PENGUJIAN 96 KOMBINASI HYPERPARAMETER TUNING (GRIDSEARCHCV)")
print("="*85)

base_estimator = IndoBERTClassifier(epochs=100, patience=5, batch_size=8)

grid_search = GridSearchCV(
    estimator=base_estimator,
    param_grid=param_grid,
    scoring='f1_macro',
    cv=custom_cv,
    refit=True,              # Otomatis mengunci bobot model urutan ke-1 (terbaik)
    return_train_score=True, # Catat skor train untuk analisis overfitting
    verbose=2                # Menampilkan progres tiap fit secara real-time
)

start_grid_time = time.time()
grid_search.fit(X_combined, y_combined)
total_grid_duration = time.time() - start_grid_time

print(f"\n[✓] 96 Kombinasi selesai dalam: {total_grid_duration / 60:.2f} menit ({total_grid_duration / 3600:.2f} jam).")

# ==============================================================================
# 5. TABEL LENGKAP 96 KOMBINASI DENGAN RANKING (UNTUK BAB 4 BUKU TA)
# ==============================================================================
results = grid_search.cv_results_

tabel_96 = pd.DataFrame({
    'Ranking': results['rank_test_score'],
    'Learning Rate': results['param_learning_rate'],
    'Max Length': results['param_max_length'],
    'Dropout Rate': results['param_dropout_rate'],
    'Weight Decay': results['param_weight_decay'],
    'Train F1-Macro': [f"{score * 100:.2f}%" for score in results['mean_train_score']],
    'Val F1-Macro': [f"{score * 100:.2f}%" for score in results['mean_test_score']],
    'Waktu Komputasi': [f"{t:.2f}s" for t in results['mean_fit_time']]
}).sort_values(by='Ranking').reset_index(drop=True)

print("\n" + "="*95)
print("TOP 10 KOMBINASI TERBAIK DARI 96 PERCOBAAN:")
print("="*95)
print(tabel_96.head(10).to_string(index=False))
print("="*95)

# Simpan semua 96 baris ke CSV
tabel_96.to_csv(OUTPUT_TABLE_PATH, index=False)
print(f"[✓] Seluruh 96 baris hasil pengujian tersimpan di: '{OUTPUT_TABLE_PATH}'")

# ==============================================================================
# 6. RINGKASAN MODEL TERBAIK & EVALUASI AKHIR
# ==============================================================================
best_estimator = grid_search.best_estimator_
y_val_pred = best_estimator.predict(val_texts)

val_acc = accuracy_score(val_labels, y_val_pred) * 100
val_f1 = f1_score(val_labels, y_val_pred, average='macro') * 100
target_names = ["Beasiswa Prestasi (0)", "Beasiswa Ekonomi (1)"]

print("\n" + "="*60)
print("RINGKASAN HASIL MODEL TERBAIK DARI 96 KOMBINASI")
print("="*60)
print(f"Total Waktu Grid Search : {total_grid_duration:.2f} detik")
print(f"Konfigurasi Parameter   : {grid_search.best_params_}")
print(f"Epoch Berhenti Optimal  : Epoch {best_estimator.best_epoch_}")
print(f"Train Loss Akhir        : {best_estimator.final_train_loss_:.4f}")
print(f"Val Loss Akhir          : {best_estimator.final_val_loss_:.4f}")
print(f"Val Accuracy Akhir      : {val_acc:.2f}%")
print(f"Val F1-Score Akhir      : {val_f1:.2f}%")
print("="*60)

print("\n[+] Classification Report Model Terbaik:")
print(classification_report(val_labels, y_val_pred, target_names=target_names, digits=4))

# Simpan Bobot Model Terbaik
os.makedirs(BEST_MODEL_DIR, exist_ok=True)
best_estimator.model.save_pretrained(BEST_MODEL_DIR)
tokenizer.save_pretrained(BEST_MODEL_DIR)
print(f"\n[✓] Bobot model ranking #1 disimpan di: '{BEST_MODEL_DIR}'")

# ==============================================================================
# 7. GRAFIK TRAINING VS VALIDATION LOSS MODEL TERBAIK
# ==============================================================================
history = best_estimator.history_
plt.figure(figsize=(7.5, 5))
plt.plot(history['epoch'], history['train_loss'], label='Training Loss', marker='o', color='#1f77b4', linewidth=2)
plt.plot(history['epoch'], history['val_loss'], label='Validation Loss', marker='s', color='#d62728', linewidth=2)
plt.axvline(x=best_estimator.best_epoch_, color='green', linestyle='--', label=f'Best Epoch ({best_estimator.best_epoch_})')
plt.title('Kurva Loss Model Terbaik (Ranking 1 GridSearchCV 96 Kombinasi)', fontsize=11, fontweight='bold', pad=12)
plt.xlabel('Epoch')
plt.ylabel('Loss (Cross Entropy)')
plt.grid(True, linestyle=':', alpha=0.6)
plt.legend()
plt.tight_layout()
plt.savefig(PLOT_LOSS_PATH, dpi=300)
plt.show()
print(f"[✓] Grafik Loss model terbaik tersimpan di: '{PLOT_LOSS_PATH}'")