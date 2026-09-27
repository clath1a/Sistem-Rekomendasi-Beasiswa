#Fine-Tuning INDO-BERT dengan Grid Search + Cari best model

import os
import copy
import time
import numpy as np
import pandas as pd
import torch
from torch.utils.data import Dataset, DataLoader
from transformers import AutoTokenizer, AutoModelForSequenceClassification, AutoConfig
from torch.optim import AdamW
from sklearn.base import BaseEstimator, ClassifierMixin
from sklearn.model_selection import train_test_split, GridSearchCV, PredefinedSplit
from sklearn.metrics import accuracy_score, f1_score, classification_report, confusion_matrix
try:
    from google.colab import drive
    drive.mount('/content/drive', force_remount=True)
    IS_COLAB = True
except Exception:
    IS_COLAB = False

# ==============================================================================
# 1. SETUP PATH & PERSIAPAN DATASET (LOCAL & GOOGLE DRIVE COMPATIBLE)
# ==============================================================================
CURRENT_DIR = os.path.dirname(os.path.abspath(__file__))
RECSYS_DIR = os.path.dirname(CURRENT_DIR)
LOCAL_DATA_DIR = os.path.join(os.path.dirname(RECSYS_DIR), "web", "database", "data")
if not os.path.exists(LOCAL_DATA_DIR):
    LOCAL_DATA_DIR = os.path.join(RECSYS_DIR, "data")
LOCAL_MODEL_DIR = os.path.join(RECSYS_DIR, "models", "best_indobert_scholarship")

if IS_COLAB and os.path.exists("/content/drive/MyDrive/Laporan TA/data_beasiswa_clean.csv"):
    INPUT_CLEAN_PATH = "/content/drive/MyDrive/Laporan TA/data_beasiswa_clean.csv"
    BEST_MODEL_DIR = "/content/drive/MyDrive/Laporan TA/best_indobert_scholarship"
    OUTPUT_TABLE_PATH = "/content/drive/MyDrive/Laporan TA/tabel_grid_search_bab4.csv"
else:
    INPUT_CLEAN_PATH = os.path.join(LOCAL_DATA_DIR, "data_beasiswa_clean.csv")
    BEST_MODEL_DIR = LOCAL_MODEL_DIR
    OUTPUT_TABLE_PATH = os.path.join(LOCAL_DATA_DIR, "tabel_grid_search_bab4.csv")

df = pd.read_csv(INPUT_CLEAN_PATH).dropna(subset=['text_clean', 'kategori']).reset_index(drop=True)

label_map = {"Beasiswa Prestasi": 0, "Beasiswa Ekonomi": 1}
df['label'] = df['kategori'].map(label_map)

# Split Stratified 80:20 (Standar Metodologi Penelitian)
train_texts, val_texts, train_labels, val_labels = train_test_split(
    df['text_clean'].tolist(),
    df['label'].tolist(),
    test_size=0.2,
    random_state=42,
    stratify=df['label']
)

# ==============================================================================
# 2. DATASET PYTORCH (OPTIMASI MEMORI GPU)
# ==============================================================================
MODEL_NAME = "indobenchmark/indobert-base-p1"
tokenizer = AutoTokenizer.from_pretrained(MODEL_NAME)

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
# 3. ESTIMATOR INDOBERT SESUAI STANDAR SCIKIT-LEARN API
# ==============================================================================
class IndoBERTClassifier(BaseEstimator, ClassifierMixin):
    def __init__(self, learning_rate=2e-5, dropout_rate=0.1, weight_decay=0.01,
                 epochs=15, patience=3, batch_size=8, random_state=42):
        self.learning_rate = learning_rate
        self.dropout_rate = dropout_rate
        self.weight_decay = weight_decay
        self.epochs = epochs
        self.patience = patience
        self.batch_size = batch_size
        self.random_state = random_state

    def fit(self, X, y):
        torch.manual_seed(self.random_state)
        self.device = torch.device("cuda" if torch.cuda.is_available() else "cpu")

        # Inisialisasi Arsitektur & Dropout Head
        config = AutoConfig.from_pretrained(
            MODEL_NAME,
            num_labels=2,
            hidden_dropout_prob=self.dropout_rate,
            attention_probs_dropout_prob=self.dropout_rate
        )
        self.model = AutoModelForSequenceClassification.from_pretrained(MODEL_NAME, config=config)
        self.model.to(self.device)

        # Pisahkan data validasi internal secara otomatis
        t_texts, v_texts, t_labels, v_labels = train_test_split(
            list(X), list(y), test_size=0.2, random_state=self.random_state, stratify=list(y)
        )

        train_loader = DataLoader(ScholarshipDataset(t_texts, t_labels), batch_size=self.batch_size, shuffle=True)
        val_loader = DataLoader(ScholarshipDataset(v_texts, v_labels), batch_size=self.batch_size, shuffle=False)

        optimizer = AdamW(self.model.parameters(), lr=self.learning_rate, weight_decay=self.weight_decay)

        best_val_loss = float('inf')
        patience_counter = 0
        self.best_model_weights_ = None
        self.best_epoch_ = 0
        self.final_train_loss_ = 0.0
        self.final_val_loss_ = 0.0

        for epoch in range(1, self.epochs + 1):
            self.model.train()
            total_train_loss = 0.0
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

            avg_train_loss = total_train_loss / len(train_loader)

            # Evaluasi per epoch
            self.model.eval()
            total_val_loss = 0.0
            with torch.no_grad():
                for batch in val_loader:
                    input_ids = batch['input_ids'].to(self.device)
                    attention_mask = batch['attention_mask'].to(self.device)
                    labels = batch['label'].to(self.device)
                    outputs = self.model(input_ids=input_ids, attention_mask=attention_mask, labels=labels)
                    total_val_loss += outputs.loss.item()

            avg_val_loss = total_val_loss / len(val_loader)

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

        if self.best_model_weights_ is not None:
            self.model.load_state_dict(self.best_model_weights_)

        return self

    def predict(self, X):
        self.model.eval()
        loader = DataLoader(ScholarshipDataset(list(X)), batch_size=self.batch_size, shuffle=False)
        preds = []
        with torch.no_grad():
            for batch in loader:
                input_ids = batch['input_ids'].to(self.device)
                attention_mask = batch['attention_mask'].to(self.device)
                outputs = self.model(input_ids=input_ids, attention_mask=attention_mask)
                preds.extend(torch.argmax(outputs.logits, dim=1).cpu().numpy())
        return np.array(preds)

# ==============================================================================
# 4. EKSEKUSI GRID SEARCH MENGGUNAKAN SCIKIT-LEARN
# ==============================================================================
# PredefinedSplit menjamin data latih dan validasi terisolasi sempurna
X_combined = np.array(train_texts + val_texts)
y_combined = np.array(train_labels + val_labels)
split_indices = [-1] * len(train_texts) + [0] * len(val_texts)
custom_cv = PredefinedSplit(test_fold=split_indices)

param_grid = {
    'learning_rate': [2e-5, 5e-5],
    'dropout_rate': [0.1, 0.2],
    'weight_decay': [0.01, 0.1]
}

start_grid_time = time.time()
base_estimator = IndoBERTClassifier(epochs=15, patience=3, batch_size=8)

grid_search = GridSearchCV(
    estimator=base_estimator,
    param_grid=param_grid,
    scoring='f1_macro',
    cv=custom_cv,
    refit=True, # Mengunci bobot model terbaik dari trial tertinggi
    verbose=1
)

grid_search.fit(X_combined, y_combined)
total_grid_duration = time.time() - start_grid_time

# ==============================================================================
# 5. TABEL HASIL SEMUA KOMBINASI (UNTUK BAB 4 BUKU TA)
# ==============================================================================
cv_results = pd.DataFrame(grid_search.cv_results_)
tabel_laporan = pd.DataFrame({
    'Ranking': cv_results['rank_test_score'],
    'Learning Rate': cv_results['param_learning_rate'],
    'Dropout': cv_results['param_dropout_rate'],
    'Weight Decay': cv_results['param_weight_decay'],
    'Mean Val F1': cv_results['mean_test_score'].apply(lambda x: f"{x:.4f}"),
    'Std Val F1': cv_results['std_test_score'].apply(lambda x: f"{x:.4f}")
}).sort_values(by='Ranking').reset_index(drop=True)

print("\n" + "="*85)
print("TABEL HASIL GRID SEARCH SEMUA KOMBINASI (RANKING TERBAIK)")
print("="*85)
print(tabel_laporan.to_string(index=False))
print("="*85)

tabel_laporan.to_csv(OUTPUT_TABLE_PATH, index=False)
print(f"[✓] Tabel Grid Search tersimpan di: '{OUTPUT_TABLE_PATH}'")

# ==============================================================================
# 6. RINGKASAN EVALUASI MODEL TERBAIK & LAPORAN AKHIR
# ==============================================================================
best_estimator = grid_search.best_estimator_
y_val_pred = best_estimator.predict(val_texts)

val_acc = accuracy_score(val_labels, y_val_pred) * 100
val_f1 = f1_score(val_labels, y_val_pred, average='macro') * 100
target_names = ["Beasiswa Prestasi (0)", "Beasiswa Ekonomi (1)"]

print("\n" + "="*60)
print("RINGKASAN HASIL EVALUASI MODEL FINAL")
print("="*60)
print(f"Total Waktu Grid Search : {total_grid_duration:.2f} detik")
print(f"Konfigurasi Parameter   : {grid_search.best_params_}")
print(f"Epoch Berhenti Optimal  : Epoch {best_estimator.best_epoch_}")
print(f"Train Loss Akhir        : {best_estimator.final_train_loss_:.4f}")
print(f"Val Loss Akhir          : {best_estimator.final_val_loss_:.4f}")
print(f"Val Accuracy Akhir      : {val_acc:.2f}%")
print(f"Val F1-Score Akhir      : {val_f1:.2f}%")
print("="*60)

print("\n[+] Classification Report Lengkap:")
print(classification_report(val_labels, y_val_pred, target_names=target_names, digits=4))

print("[+] Confusion Matrix:")
cm = confusion_matrix(val_labels, y_val_pred)
cm_df = pd.DataFrame(
    cm,
    index=['Aktual Prestasi', 'Aktual Ekonomi'],
    columns=['Prediksi Prestasi', 'Prediksi Ekonomi']
)
print(cm_df.to_string())

# ==============================================================================
# 7. PENYIMPANAN BOBOT MODEL UNTUK TAHAP COSINE SIMILARITY
# ==============================================================================
os.makedirs(BEST_MODEL_DIR, exist_ok=True)
best_estimator.model.save_pretrained(BEST_MODEL_DIR)
tokenizer.save_pretrained(BEST_MODEL_DIR)
print(f"\n[✓] Checkpoint bobot terbaik tersimpan di: '{BEST_MODEL_DIR}'")