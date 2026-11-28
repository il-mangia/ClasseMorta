# ClasseMorta

**Un client alternativo, moderno e open source per il registro elettronico ClasseViva.**

> ## **Disclaimer importante**  
> ClasseMorta è un progetto **amatoriale, non ufficiale e a scopo didattico**.  
> **Non è affiliato, associato, autorizzato, approvato o sostenuto in alcun modo da Spaggiari S.p.A. o da ClasseViva.**  
> Tutti i marchi citati appartengono ai rispettivi proprietari.  
> L'uso di questo software è a proprio rischio e pericolo. Non ci assumiamo responsabilità per eventuali malfunzionamenti, perdita di dati o violazioni dei termini di servizio di ClasseViva.

---

## 🎯 Obiettivo

Creare un client web migliore di quello ufficiale, che dopo gli ultimi aggiornamenti ha smesso di funzionare come desiderano gli studenti.  
ClasseMorta nasce per offrire:

- Un'interfaccia **veloce, pulita e moderna** (web dashboard)
- Accesso ai dati tramite le **API non ufficiali** della libreria [`Classeviva.py`](https://pypi.org/project/Classeviva.py/)
- **Funzioni extra** pensate dagli studenti per gli studenti (es. To-Do list locale, note personali, ecc.)
- Nessuna modifica ai dati del registro: il client è **sola lettura** su ClasseViva

---

## 🛠 Stack tecnologico

| Componente | Tecnologia |
|------------|------------|
| Backend API | **Flask** (Python 3.10+) |
| Libreria ClasseViva | [`Classeviva.py`](https://pypi.org/project/Classeviva.py/) |
| Frontend | HTML + **Tailwind CSS** + **Alpine.js** |
| Database locale | SQLite (per To-Do list e preferenze) - SQLAlchemy 2.0 |
| Server WSGI | Flask development server (Gunicorn per produzione) |

---

## 📁 Struttura del progetto

```text
ClasseMorta/
├── app/
│   ├── main.py              # Entry point Flask
│   ├── core/                # Config, auth, client ClasseViva, exceptions
│   ├── modules/             # Moduli per ogni sezione (voti, compiti, agenda, ecc.)
│   ├── static/              # CSS, JS, assets compilati
│   └── templates/           # Template HTML (Jinja2)
├── docs/
│   └── project.md           # Specifica completa del progetto
├── requirements.txt
├── LICENSE
└── README.md
```

---

## 🚀 Avvio rapido

```bash
# 1. Clona la repository
git clone https://github.com/il-mangia/ClasseMorta
cd ClasseMorta

# 2. Crea un ambiente virtuale e installa le dipendenze
python -m venv .venv
source .venv/bin/activate  # Windows: .venv\Scripts\activate
pip install -r requirements.txt

# 3. Avvia il server di sviluppo
python -m flask --app app.main run --reload --port 5000

# 4. Apri nel browser
[http://localhost:5000](http://localhost:5000/)
```

---

## 📄 Licenza

Questo progetto è rilasciato sotto licenza **MIT License** — vedi il file [LICENSE](LICENSE) per i dettagli.

La libreria `Classeviva.py` utilizzata come dipendenza è rilasciata sotto la sua licenza (MIT). Questo progetto non ne modifica né ridistribuisce il codice, la importa come dipendenza esterna.

---

## 🤝 Contribuire

È un progetto amatoriale: issue, PR e suggerimenti sono benvenuti!  
Ricorda: **niente credenziali nel codice**, **sola lettura su ClasseViva**, **rispetto dei ToS**.

---

## 📞 Contatti / Segnalazioni

- Repository: [github.com/il-mangia/ClasseMorta](https://github.com/il-mangia/ClasseMorta)
- Per problemi di sicurezza o segnalazioni: apri una issue privata o contatta il maintainer.

---

Questo progetto non dispone di alcuna licenza software poiché non è un progetto ufficiale del Gruppo Spaggiari Parma S.p.A.
*Fatto con ❤️ da studenti, per studenti.*
