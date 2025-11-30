from beanie import Document
from pydantic import Field
from typing import List, Optional, Dict, Any
from datetime import datetime, timezone
from uuid import uuid4

class ChatRoom(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    room_name: Optional[str] = None
    room_type: str = "direct"
    description: Optional[str] = None
    avatar: Optional[str] = None
    created_by: str
    is_active: bool = True
    last_message_at: Optional[datetime] = None
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    updated_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "chat_rooms"
        indexes = ["created_by", "room_type"]

class ChatMessage(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    room_id: str
    sender_id: str
    message_type: str = "text"
    message_text: Optional[str] = None
    file_url: Optional[str] = None
    file_name: Optional[str] = None
    file_type: Optional[str] = None
    reply_to_id: Optional[str] = None
    is_edited: bool = False
    is_deleted: bool = False
    read_by: List[str] = []
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    updated_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "chat_messages"
        indexes = ["room_id", "sender_id", "created_at"]

class ChatParticipant(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    room_id: str
    user_id: str
    role: str = "member"
    is_muted: bool = False
    last_read_at: Optional[datetime] = None
    joined_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "chat_participants"
        indexes = ["room_id", "user_id"]
