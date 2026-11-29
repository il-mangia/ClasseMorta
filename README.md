<div align="center">

![ClasseMorta Banner](https://raw.githubusercontent.com/il-mangia/ClasseMorta/main/Banner.png)

# 💀 ClasseMorta

**Un client alternativo, moderno e open source per il registro elettronico ClasseViva.**

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg?style=for-the-badge)](LICENSE)
[![Python](https://img.shields.io/badge/Python-3.10%2B-3776AB?style=for-the-badge&logo=python&logoColor=white)](https://www.python.org/)
[![Flask](https://img.shields.io/badge/Flask-Backend-000000?style=for-the-badge&logo=flask&logoColor=white)](https://flask.palletsprojects.com/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-UI-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)](https://tailwindcss.com/)

[Obiettivo](#-obiettivo) • [Stack Tecnologico](#-stack-tecnologico) • [Struttura](#-struttura-del-progetto) • [Avvio Rapido](#-avvio-rapido) • [Contribuire](#-contribuire)

</div>

---

> ## ⚠️ Disclaimer importante
> ClasseMorta è un progetto **amatoriale, non ufficiale e a scopo didattico**.  
> **Non è affiliato, associato, autorizzato, approvato o sostenuto in alcun modo da Spaggiari S.p.A. (Gruppo Spaggiari Parma S.p.A.) o da ClasseViva.**  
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
| Database locale | **SQLite** (per To-Do list e preferenze) — **SQLAlchemy 2.0** |
| Server WSGI | Flask development server (**Gunicorn** per produzione) |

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
