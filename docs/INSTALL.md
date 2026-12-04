# Installazione e avvio

Esegui i comandi dalla radice del repository. Servono Python 3.10+ e Node.js 20+.

```bash
python -m venv .venv
source .venv/bin/activate
pip install -r requirements.txt
npm install
npm run build
cp .env.example .env
```

Su Windows PowerShell, usa `.venv\Scripts\Activate.ps1` per attivare l'ambiente e
`Copy-Item .env.example .env` per copiare la configurazione.

Gli asset generati finiscono in `app/static/vendor/`. Esegui `npm run build`
dopo ogni modifica ai template o alle dipendenze frontend. Includi questa
cartella quando distribuisci l'applicazione.

## Sviluppo locale

Per provare l'app in HTTP su `127.0.0.1`, imposta `SESSION_COOKIE_SECURE=false`
nel file `.env` locale. Avvia `python -m app.main` e apri
`http://127.0.0.1:5000/login`.

## Produzione

Esegui l'app con un solo processo WSGI. Le sessioni ClasseViva risiedono nella
memoria del processo e vengono perse al riavvio. I thread servono richieste
contemporanee di sessioni diverse.

```bash
gunicorn --workers 1 --threads 8 --bind 127.0.0.1:8000 app.main:app
```

Configura un proxy HTTPS e imposta `PUBLIC_ORIGIN` sull'origine esatta,
ad esempio `https://registro.example.org`, senza percorso né barra finale.
Conserva l'header `Host` originale. Imposta `TRUST_PROXY=true` solo se il
backend è raggiungibile esclusivamente da un proxy fidato che sovrascrive gli
header `X-Forwarded-For` e `X-Forwarded-Proto`. Mantieni
`SESSION_COOKIE_SECURE=true` e `DEBUG=false`.

Conserva la directory `data/` su un volume persistente protetto. Se usi un
percorso diverso, `DATABASE_URL` accetta una URL SQLite con driver
`sqlite+aiosqlite`.

I test locali usano un database temporaneo e un client ClasseViva simulato.

```bash
python -m unittest discover -s tests
```
