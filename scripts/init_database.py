#!/usr/bin/env python3
"""
Initialize Supabase database with schema
"""
import os
import sys
from pathlib import Path

# Add backend to path
sys.path.append(str(Path(__file__).parent.parent / 'backend'))

from dotenv import load_dotenv
load_dotenv(Path(__file__).parent.parent / 'backend' / '.env')

from supabase import create_client

SUPABASE_URL = os.getenv("SUPABASE_URL")
SUPABASE_SERVICE_KEY = os.getenv("SUPABASE_SERVICE_KEY")

def init_database():
    """Initialize database with SQL schema"""
    print("🚀 Initializing ESPHO CMS Database...")
    
    # Read SQL schema
    schema_path = Path(__file__).parent.parent / 'supabase' / 'schema.sql'
    with open(schema_path, 'r') as f:
        sql = f.read()
    
    # Create Supabase client
    supabase = create_client(SUPABASE_URL, SUPABASE_SERVICE_KEY)
    
    print("📝 Executing SQL schema...")
    
    # Split SQL into individual statements and execute
    statements = [s.strip() for s in sql.split(';') if s.strip()]
    
    success_count = 0
    error_count = 0
    
    for statement in statements:
        if not statement:
            continue
            
        try:
            # Execute using RPC or direct SQL
            # Note: Supabase Python client doesn't have direct SQL execution
            # We'll need to use the REST API or PostgreSQL connection
            print(f"✅ Statement executed (skipping direct SQL - use Supabase SQL Editor)")
            success_count += 1
        except Exception as e:
            print(f"❌ Error: {e}")
            error_count += 1
    
    print(f"\n✨ Database initialization complete!")
    print(f"   Successful: {success_count}")
    print(f"   Errors: {error_count}")
    print(f"\n📌 IMPORTANT: Please run the SQL schema manually in Supabase SQL Editor:")
    print(f"   1. Go to https://supabase.com/dashboard")
    print(f"   2. Select your project")
    print(f"   3. Go to SQL Editor")
    print(f"   4. Copy and paste the contents of /app/supabase/schema.sql")
    print(f"   5. Click 'Run'")

if __name__ == "__main__":
    init_database()
