from motor.motor_asyncio import AsyncIOMotorClient
from beanie import init_beanie
import os
from dotenv import load_dotenv

load_dotenv()

# MongoDB client
mongodb_client: AsyncIOMotorClient = None

async def connect_to_mongo():
    """Connect to MongoDB database"""
    global mongodb_client
    mongo_url = os.getenv("MONGO_URL")
    
    if not mongo_url:
        raise ValueError("MONGO_URL environment variable is not set")
    
    import ssl
    
    # Create SSL context to bypass strict SSL verification (OpenSSL 3.x compatibility)
    mongodb_client = AsyncIOMotorClient(
        mongo_url,
        ssl_cert_reqs=ssl.CERT_NONE,
        tlsAllowInvalidCertificates=True,
        serverSelectionTimeoutMS=10000
    )
    
    # Import all document models
    from models.user import User, UserSession, OTPCode, PasswordResetToken
    from models.role import Role, Permission, RolePermission, UserPermissionOverride
    from models.content_models import (
        Content, ContentVersion, ContentComment, ContentLike,
        Category, CategoryContent, Event, Publication, PublicationFile,
        PublicationReview, Announcement, Form, FormSubmission,
        FormField, MemberProfile, Donation, MembershipPlan,
        UserMembership, KnowledgeResource, ActivityLog, Page
    )
    from models.chat import ChatRoom, ChatMessage, ChatParticipant
    
    # Initialize Beanie with document models
    database = mongodb_client.espho_cms
    await init_beanie(
        database=database,
        document_models=[
            User, UserSession, OTPCode, PasswordResetToken,
            Role, Permission, RolePermission, UserPermissionOverride,
            Content, ContentVersion, ContentComment, ContentLike,
            Category, CategoryContent, Event, Publication, PublicationFile,
            PublicationReview, Announcement, Form, FormSubmission,
            FormField, MemberProfile, Donation, MembershipPlan,
            UserMembership, KnowledgeResource, ActivityLog, Page,
            ChatRoom, ChatMessage, ChatParticipant
        ]
    )
    
    print("✅ Connected to MongoDB successfully")

async def close_mongo_connection():
    """Close MongoDB connection"""
    global mongodb_client
    if mongodb_client:
        mongodb_client.close()
        print("❌ Closed MongoDB connection")

def get_database():
    """Get MongoDB database instance"""
    return mongodb_client.espho_cms
