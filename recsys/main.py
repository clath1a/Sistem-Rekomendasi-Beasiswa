from fastapi import FastAPI
from pydantic import BaseModel
from typing import List

# Placeholder for INDOBERT initialization
# from transformers import AutoTokenizer, AutoModel
# import torch
# from sklearn.metrics.pairwise import cosine_similarity
# import numpy as np

app = FastAPI(title="Scholarship Recommendation API", version="1.0")

class Scholarship(BaseModel):
    id: int
    title: str
    description: str

class UserProfile(BaseModel):
    user_id: int
    profile_text: str # Text description of the user's background, skills, etc.
    scholarships: List[Scholarship]

class RecommendationResult(BaseModel):
    scholarship_id: int
    score: float

@app.get("/")
def read_root():
    return {"message": "Welcome to Scholarship Recommendation API"}

@app.post("/recommend", response_model=List[RecommendationResult])
def get_recommendations(data: UserProfile):
    """
    Endpoint to receive user profile text and a list of scholarships,
    then return the recommended scholarships sorted by score.
    """
    # TODO: Implement INDOBERT embedding generation and cosine similarity calculation here.
    
    # Dummy implementation for now
    results = []
    for scholarship in data.scholarships:
        # Dummy score calculation
        score = 0.5 + (scholarship.id * 0.01) # Just a random dummy calculation
        results.append(RecommendationResult(scholarship_id=scholarship.id, score=score))
    
    # Sort by score descending
    results.sort(key=lambda x: x.score, reverse=True)
    
    return results
