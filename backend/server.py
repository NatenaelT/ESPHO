from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from contextlib import asynccontextmanager
import os
from dotenv import load_dotenv

# Load environment variables
load_dotenv()

# Import database connection
from database.mongodb import connect_to_mongo, close_mongo_connection

# Import routers
from routers import auth, roles, users, content, events, publications

# Lifespan context manager for startup/shutdown
@asynccontextmanager
async def lifespan(app: FastAPI):
    # Startup: Connect to MongoDB
    await connect_to_mongo()
    yield
    # Shutdown: Close MongoDB connection
    await close_mongo_connection()

# Create FastAPI app
app = FastAPI(
    title="ESPHO CMS API",
    description="Ethiopian Society of Pediatric Hemato-Oncologists Content Management System",
    version="1.0.0",
    lifespan=lifespan
)

# CORS middleware
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],  # In production, specify your frontend URL
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Include routers
app.include_router(auth.router)
app.include_router(roles.router)
app.include_router(users.router)
app.include_router(content.router)
app.include_router(events.router)
app.include_router(publications.router)

# Health check endpoint
@app.get("/api/health")
async def health_check():
    return {
        "status": "healthy",
        "service": "ESPHO CMS API",
        "version": "1.0.0",
        "database": "MongoDB"
    }

# Root endpoint
@app.get("/api")
async def root():
    return {
        "message": "Welcome to ESPHO CMS API",
        "docs": "/docs",
        "health": "/api/health"
    }

if __name__ == "__main__":
    import uvicorn
    uvicorn.run(app, host="0.0.0.0", port=8001)
