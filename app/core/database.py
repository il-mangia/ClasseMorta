"""
Database locale (SQLite) per To-Do list, preferenze utente e cache.
Usa SQLAlchemy 2.0 + aiosqlite per supporto async.
"""
from datetime import date, datetime
from sqlalchemy.exc import IntegrityError
from typing import Optional, List
from sqlalchemy import (
    Column, Integer, String, Text, Boolean, DateTime, ForeignKey, create_engine, select
)
from sqlalchemy.orm import declarative_base, relationship, sessionmaker, Session
from sqlalchemy.ext.asyncio import create_async_engine, AsyncSession, async_sessionmaker
from app.core.config import settings

Base = declarative_base()


class User(Base):
    """Utente locale (collegato alla sessione ClasseViva)."""
    __tablename__ = "users"

    id = Column(Integer, primary_key=True, index=True)
    username = Column(String(100), unique=True, index=True, nullable=False)
    display_name = Column(String(200), nullable=True)
    created_at = Column(DateTime, default=datetime.utcnow)
    updated_at = Column(DateTime, default=datetime.utcnow, onupdate=datetime.utcnow)

    # Relazioni
    todos = relationship("TodoItem", back_populates="user", cascade="all, delete-orphan")
    preferences = relationship("UserPreference", back_populates="user", cascade="all, delete-orphan")


class TodoItem(Base):
    """Elemento della To-Do list personale dello studente."""
    __tablename__ = "todo_items"

    id = Column(Integer, primary_key=True, index=True)
    user_id = Column(Integer, ForeignKey("users.id"), nullable=False, index=True)
    title = Column(String(500), nullable=False)
    description = Column(Text, nullable=True)
    completed = Column(Boolean, default=False, nullable=False)
    priority = Column(Integer, default=0, nullable=False)  # 0=bassa, 1=media, 2=alta
    due_date = Column(DateTime, nullable=True)  # Scadenza opzionale
    source = Column(String(50), default="manual", nullable=False)  # manual, classeviva_homework, classeviva_agenda
    source_id = Column(String(100), nullable=True)  # ID originale se da ClasseViva
    created_at = Column(DateTime, default=datetime.utcnow)
    updated_at = Column(DateTime, default=datetime.utcnow, onupdate=datetime.utcnow)
    completed_at = Column(DateTime, nullable=True)

    # Relazione
    user = relationship("User", back_populates="todos")


class UserPreference(Base):
    """Preferenze utente (tema, notifiche, ecc.)."""
    __tablename__ = "user_preferences"

    id = Column(Integer, primary_key=True, index=True)
    user_id = Column(Integer, ForeignKey("users.id"), nullable=False, unique=True)
    key = Column(String(100), nullable=False)
    value = Column(Text, nullable=True)
    updated_at = Column(DateTime, default=datetime.utcnow, onupdate=datetime.utcnow)

    user = relationship("User", back_populates="preferences")


class CacheEntry(Base):
    """Cache generica per risposte API ClasseViva (opzionale)."""
    __tablename__ = "cache_entries"

    id = Column(Integer, primary_key=True, index=True)
    key = Column(String(200), unique=True, index=True, nullable=False)
    value = Column(Text, nullable=False)  # JSON serializzato
    expires_at = Column(DateTime, nullable=False)
    created_at = Column(DateTime, default=datetime.utcnow)


# --- Database engine e sessioni ---

# Engine sincrono (per init/migrazioni)
sync_engine = create_engine(
    settings.DATABASE_URL.replace("sqlite+aiosqlite", "sqlite"),
    connect_args={"check_same_thread": False},
    echo=False,
    hide_parameters=True,
)

# Engine asincrono (per uso runtime)
async_engine = create_async_engine(
    settings.DATABASE_URL,
    connect_args={"check_same_thread": False},
    echo=False,
    hide_parameters=True,
)

# Session factories
SyncSessionLocal = sessionmaker(bind=sync_engine, autoflush=False, autocommit=False)
AsyncSessionLocal = async_sessionmaker(bind=async_engine, class_=AsyncSession, expire_on_commit=False)


def init_db() -> None:
    """Crea tutte le tabelle se non esistono."""
    Base.metadata.create_all(bind=sync_engine)


async def async_init_db() -> None:
    """Crea tutte le tabelle in modo asincrono."""
    async with async_engine.begin() as conn:
        await conn.run_sync(Base.metadata.create_all)


def get_sync_db() -> Session:
    """Dependency per sessione sincrona (FastAPI sync routes)."""
    db = SyncSessionLocal()
    try:
        yield db
    finally:
        db.close()


async def get_async_db() -> AsyncSession:
    """Dependency per sessione asincrona (FastAPI async routes)."""
    async with AsyncSessionLocal() as session:
        yield session


# --- Helper CRUD per To-Do ---

def get_or_create_user(db: Session, username: str, display_name: str = None) -> User:
    """Ottiene o crea un utente locale."""
    user = db.query(User).filter(User.username == username).first()
    if not user:
        user = User(username=username, display_name=display_name or username)
        db.add(user)
        try:
            db.commit()
        except IntegrityError:
            db.rollback()
            return db.query(User).filter(User.username == username).one()
        db.refresh(user)
    return user


TODO_FIELDS = {"title", "description", "priority", "due_date", "completed"}


def validated_todo(data, creating=False):
    if not isinstance(data, dict):
        return None
    fields = TODO_FIELDS - {"completed"} if creating else TODO_FIELDS
    if data.keys() - fields or (creating and "title" not in data):
        return None
    result = dict(data)
    if "title" in result:
        title = result["title"]
        if not isinstance(title, str) or not title.strip() or len(title.strip()) > 500:
            return None
        result["title"] = title.strip()
    if "description" in result:
        description = result["description"]
        if description is not None and (not isinstance(description, str) or len(description) > 5000):
            return None
    if "priority" in result and (type(result["priority"]) is not int or result["priority"] not in (0, 1, 2)):
        return None
    if "completed" in result and type(result["completed"]) is not bool:
        return None
    if result.get("due_date") is not None:
        due_date = result["due_date"]
        if not isinstance(due_date, str) or len(due_date) != 10:
            return None
        try:
            day = date.fromisoformat(due_date)
        except ValueError:
            return None
        if day.isoformat() != due_date:
            return None
        result["due_date"] = datetime.combine(day, datetime.min.time())
    return result


def create_todo(db: Session, user_id: int, title: str, **kwargs) -> TodoItem:
    """Crea un nuovo To-Do item con campi già validati."""
    todo = TodoItem(user_id=user_id, title=title, **kwargs)
    db.add(todo)
    db.commit()
    db.refresh(todo)
    return todo


def get_todos(db: Session, user_id: int, completed: Optional[bool] = None) -> List[TodoItem]:
    """Ottiene i To-Do di un utente, opzionalmente filtrati per completato."""
    query = db.query(TodoItem).filter(TodoItem.user_id == user_id)
    if completed is not None:
        query = query.filter(TodoItem.completed == completed)
    return query.order_by(TodoItem.priority.desc(), TodoItem.due_date.asc().nullslast(), TodoItem.created_at.desc()).all()


def update_todo(db: Session, todo_id: int, user_id: int, **kwargs) -> Optional[TodoItem]:
    """Aggiorna un To-Do item."""
    todo = db.query(TodoItem).filter(TodoItem.id == todo_id, TodoItem.user_id == user_id).first()
    if not todo:
        return None
    for key in TODO_FIELDS.intersection(kwargs):
        setattr(todo, key, kwargs[key])
    if "completed" in kwargs and kwargs["completed"] and not todo.completed_at:
        todo.completed_at = datetime.utcnow()
    elif "completed" in kwargs and not kwargs["completed"]:
        todo.completed_at = None
    todo.updated_at = datetime.utcnow()
    db.commit()
    db.refresh(todo)
    return todo


def delete_todo(db: Session, todo_id: int, user_id: int) -> bool:
    """Elimina un To-Do item."""
    todo = db.query(TodoItem).filter(TodoItem.id == todo_id, TodoItem.user_id == user_id).first()
    if not todo:
        return False
    db.delete(todo)
    db.commit()
    return True