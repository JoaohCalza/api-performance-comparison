import os
from typing import Annotated, List

from fastapi import FastAPI, HTTPException, Path
from passlib.hash import bcrypt
from pydantic import BaseModel, EmailStr
from sqlalchemy import URL, create_engine, text
from sqlalchemy.exc import IntegrityError

app = FastAPI()

engine = create_engine(
    URL.create(
        "postgresql+psycopg2",
        username=os.getenv("DB_USER", "postgres"),
        password=os.getenv("DB_PASSWORD", "senha"),
        host=os.getenv("DB_HOST", "localhost"),
        port=int(os.getenv("DB_PORT", "5432")),
        database=os.getenv("DB_NAME", "masterdb"),
    ),
    pool_size=20,
    max_overflow=0,
    pool_pre_ping=True,
)

# Limite da coluna id (integer no PostgreSQL)
UserId = Annotated[int, Path(ge=1, le=2147483647)]

# --------------------------
# Modelos Pydantic
# --------------------------
class User(BaseModel):
    name: str
    email: EmailStr
    user: str
    password: str

class UserOut(BaseModel):
    id: int
    name: str
    email: EmailStr
    user: str

# --------------------------
# Banco
# --------------------------
def init_db():
    with engine.begin() as conn:
        # As duas instâncias sobem juntas: o lock evita que criem a tabela ao mesmo tempo
        conn.execute(text("SELECT pg_advisory_xact_lock(1)"))
        conn.execute(text("""
            CREATE TABLE IF NOT EXISTS users_python (
                id SERIAL PRIMARY KEY,
                name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                "user" TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL
            )
        """))

init_db()

def user_params(user: User) -> dict:
    return {
        "name": user.name,
        "email": user.email,
        "user": user.user,
        "password": bcrypt.hash(user.password[:72]),
    }

# --------------------------
# CRUD
# --------------------------
@app.post("/users", response_model=UserOut)
def create_user(user: User):
    params = user_params(user)
    try:
        with engine.begin() as conn:
            row = conn.execute(text("""
                INSERT INTO users_python (name, email, "user", password)
                VALUES (:name, :email, :user, :password)
                RETURNING id, name, email, "user"
            """), params).mappings().one()
    except IntegrityError:
        raise HTTPException(status_code=400, detail="Email or user already exists")
    return row

@app.get("/users", response_model=List[UserOut])
def get_users():
    with engine.connect() as conn:
        return conn.execute(
            text('SELECT id, name, email, "user" FROM users_python ORDER BY id')
        ).mappings().all()

@app.get("/users/{id}", response_model=UserOut)
def get_user(id: UserId):
    with engine.connect() as conn:
        row = conn.execute(
            text('SELECT id, name, email, "user" FROM users_python WHERE id = :id'), {"id": id}
        ).mappings().first()
    if not row:
        raise HTTPException(status_code=404, detail="User not found")
    return row

@app.put("/users/{id}", response_model=UserOut)
def update_user(id: UserId, updated_user: User):
    params = user_params(updated_user)
    try:
        with engine.begin() as conn:
            row = conn.execute(text("""
                UPDATE users_python
                SET name = :name, email = :email, "user" = :user, password = :password
                WHERE id = :id
                RETURNING id, name, email, "user"
            """), {**params, "id": id}).mappings().first()
    except IntegrityError:
        raise HTTPException(status_code=400, detail="Email or user already exists")
    if not row:
        raise HTTPException(status_code=404, detail="User not found")
    return row

@app.delete("/users/{id}")
def delete_user(id: UserId):
    with engine.begin() as conn:
        result = conn.execute(text("DELETE FROM users_python WHERE id = :id"), {"id": id})
    if result.rowcount == 0:
        raise HTTPException(status_code=404, detail="User not found")
    return {"message": "Deleted"}
