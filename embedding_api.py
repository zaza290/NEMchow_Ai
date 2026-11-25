from fastapi import FastAPI
from pydantic import BaseModel
from sentence_transformers import SentenceTransformer

app = FastAPI()

MODEL_NAME = "sentence-transformers/all-MiniLM-L6-v2"

print("Loading embedding model...")
model = SentenceTransformer(MODEL_NAME)
print("Embedding model loaded successfully!")


class EmbeddingRequest(BaseModel):
    text: str


@app.get("/")
def home():
    return {
        "message": "NEMChow AI local embedding API is running"
    }


@app.post("/embed")
def create_embedding(request: EmbeddingRequest):
    embedding = model.encode(request.text).tolist()

    return {
        "model": MODEL_NAME,
        "dimensions": len(embedding),
        "embedding": embedding
    }