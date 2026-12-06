# uDantego.pl [Forum Engine]

**Autorski silnik forum internetowego rozwijany dla platformy uDantego.pl.**

uDantego.pl Forum Engine to autorski system forumowy oparty na PHP i MySQL, rozwijany z myślą o stworzeniu rozbudowanej platformy społecznościowej. Projekt obejmuje system dyskusji, zarządzanie użytkownikami, rozbudowane uprawnienia, komunikację, moderację oraz dodatkowe moduły administracyjne.

Silnik był rozwijany niezależnie, z naciskiem na modularność, możliwość dalszej rozbudowy i indywidualny charakter interfejsu.

Tabele mysql znajdują się w sql/table.sql

---

## Spis treści

- [Informacje o projekcie](#informacje-o-projekcie)
- [Technologie](#technologie)
- [Funkcjonalności](#funkcjonalności)
  - [System forumowy](#1-system-forumowy)
  - [Użytkownicy i profile](#2-użytkownicy-i-profile)
  - [System rang i uprawnień](#3-system-rang-i-uprawnień)
  - [Komunikacja](#4-komunikacja)
  - [Dodatkowe moduły](#5-dodatkowe-moduły)
  - [Administracja i moderacja](#6-administracja-i-moderacja)
  - [Interfejs użytkownika](#7-interfejs-użytkownika)
- [System BOT](#system-bot)
- [Struktura technologiczna](#struktura-technologiczna)
- [Plany rozwoju](#plany-rozwoju)
- [Autor](#autor)

---

## Informacje o projekcie

| Informacja | Wartość |
|---|---|
| Nazwa | uDantego Forum Engine |
| Platforma | uDantego.pl |
| Typ projektu | Autorski silnik forumowy |
| Backend | PHP |
| Baza danych | MySQL |
| Dostęp do bazy | PDO |
| Frontend | HTML, CSS, JavaScript |
| Edytor treści | TinyMCE |
| Ikony | Font Awesome |
| Czcionka | Poppins |
| Interfejs | Dark UI / Responsive Design |

## Technologie

### Backend
- PHP – logika aplikacji i obsługa żądań.
- MySQL – przechowywanie danych użytkowników, tematów, wiadomości i pozostałych elementów forum.
- PDO – komunikacja z bazą danych.
- PHP Sessions – zarządzanie sesjami użytkowników.

### Frontend
- HTML5.
- CSS3.
- JavaScript.
- TinyMCE 8 – edytor treści.
- Font Awesome – ikony.
- Poppins – typografia.

---

# Funkcjonalności

## 1. System forumowy

Podstawowy moduł odpowiedzialny za prowadzenie dyskusji i zarządzanie strukturą forum.

- Tworzenie kategorii i podkategorii.
- Tworzenie nowych tematów (postów).
- Odpowiadanie na istniejące tematy (subposty).
- Edycja i formatowanie treści.
- Edytor TinyMCE.
- Obsługa BBCode.
- Wstawianie obrazów.
- Osadzanie materiałów YouTube.
- Dodawanie linków.
- Obsługa załączników.
- System tagów przypisywanych do tematów.
- Prezentacja tematów i odpowiedzi.
- Statystyki aktywności poszczególnych działów.

## 2. Użytkownicy i profile

Moduł zarządzania kontami i aktywnością społeczności.

- Rejestracja użytkowników.
- Logowanie i wylogowywanie.
- Akceptacja nowych kont przez administrację.
- Profile użytkowników.
- Awatary.
- System reputacji.
- Lista użytkowników.
- Lista zbanowanych użytkowników.
- Informacje o aktywności.
- Status online.
- System rang i grup.
- Personalizacja wyglądu nazw użytkowników.

## 3. System rang i uprawnień

Forum wykorzystuje własny system rang, który pozwala kontrolować dostęp do wybranych funkcji.

### Dostępne rangi

| Ranga | Przeznaczenie |
|---|---|
| `creator` | Twórca projektu |
| `owner` | Właściciel forum |
| `admin` | Administrator |
| `mod` | Moderator |
| `user` | Standardowy użytkownik |

System obejmuje między innymi:

- Ograniczenia publikowania tematów w wybranych działach.
- Uprawnienia do dodawania tagów.
- Kontrolę dostępu do paneli administracyjnych.
- Rozróżnianie uprawnień moderatorów i administratorów.
- Funkcje renderowania rang i nazw użytkowników.

Wykorzystywane funkcje pomocnicze:
- `renderGroup()` – prezentacja grupy użytkownika.
- `renderUsername()` – prezentacja nazwy użytkownika.

## 4. Komunikacja

### Chatbox

System komunikacji dostępny dla użytkowników forum.

- Wysyłanie wiadomości.
- Wyświetlanie wiadomości użytkowników.
- Ranking TOP 3 najaktywniejszych użytkowników chatboxa.
- Integracja z systemem BOT.

### Prywatne wiadomości (PM)

- Wysyłanie prywatnych wiadomości.
- Odbieranie wiadomości.
- Lista ostatnich wiadomości.
- Informacja o nieprzeczytanych wiadomościach.
- Licznik nowych wiadomości.
- Powiadomienia o nowych wiadomościach.

### Powiadomienia

- System powiadomień użytkowników.
- Licznik nieprzeczytanych powiadomień.
- Podgląd ostatnich powiadomień.
- Przekierowanie do pełnej listy powiadomień.

## 5. Dodatkowe moduły

### Lista TODO

Autorski moduł zarządzania zadaniami inspirowany Trello.

Dostępne statusy:
- Do zrobienia.
- W trakcie.
- Zrobione.

Funkcjonalności:
- Tytuł zadania.
- Opis.
- Priorytet.
- Kolor zadania.
- Procentowy postęp realizacji.
- Pasek postępu.
- Podział zadań według statusów.

### Kalendarz wydarzeń

Moduł prezentujący wydarzenia społeczności.

- Widok miesięczny.
- Nawigacja między miesiącami.
- Oznaczanie dni z wydarzeniami.
- Lista nadchodzących wydarzeń.
- Szczegóły wydarzeń w oknie modalnym.

### System ogłoszeń

Slider ogłoszeń zintegrowany z nagłówkiem forum.

Obsługiwane typy:
- `INFO`
- `UPDATE`
- `WARNING`
- `EVENT`

Dostępne informacje:
- Tytuł i treść ogłoszenia.
- Autor.
- Data publikacji.
- Ikona autora.
- Obraz tła przypisany do ogłoszenia.
- Nawigacja między ogłoszeniami.

### Pozostałe podstrony

- Wyszukiwarka forum.
- Lista odznak.
- Lista tytułów.
- Sklep.
- Zmiana kodu odzyskiwania.
- Informacje o administracji.
- Lista użytkowników.
- Lista banów.

## 6. Administracja i moderacja

Silnik posiada osobne obszary przeznaczone dla administracji i moderatorów.

- ACP – panel administracyjny.
- MCP – panel moderacyjny.
- Zarządzanie dostępem użytkowników.
- Kontrola akceptacji kont.
- System banów.
- Tryb przerwy technicznej.
- Zarządzanie ustawieniami forum.
- System uprawnień oparty na rangach.

## 7. Interfejs użytkownika

Interfejs został zaprojektowany jako autorski, ciemny motyw z wyraźnymi akcentami kolorystycznymi.

Główne założenia:
- Dark UI.
- Responsywny układ RWD.
- Obsługa komputerów, tabletów i telefonów.
- Rozwijane menu nawigacyjne.
- Menu użytkownika.
- Powiadomienia i prywatne wiadomości w headerze.
- Animacje i efekty hover.
- Dynamiczne elementy interfejsu.
- Dedykowane arkusze CSS dla poszczególnych modułów.

---

# System BOT

Jednym z planowanych rozszerzeń silnika jest autorski BOT forumowy.

Docelowo ma on obsługiwać:

### Automatyczne wiadomości
- Powitania nowych użytkowników.
- Automatyczne odpowiedzi w chatboxie.
- Reakcje na wybrane słowa kluczowe.
- Wiadomości prywatne przez system PM.

### AI-lite Moderation
- Wykrywanie spamu.
- Wykrywanie reklam.
- Analiza niedozwolonych linków.
- Wykrywanie wyzwisk i obraźliwych treści.
- Oznaczanie podejrzanych tematów.
- Oznaczanie podejrzanych odpowiedzi.
- Zgłaszanie treści wymagających interwencji moderatora.

System ma korzystać z danych forumowych, między innymi `forum_chat`, `forum_pms`, `forum_posts` i `forum_subposts`.

*Moduł BOT jest planowanym obszarem rozwoju – nie wszystkie wymienione funkcjonalności są obecnie ukończone.*

---

# Struktura technologiczna

Silnik opiera się na relacyjnej bazie MySQL.

Przykładowe główne tabele:

| Tabela | Przeznaczenie |
|---|---|
| `forum_users` | Konta użytkowników |
| `forum_posts` | Tematy forum |
| `forum_subposts` | Odpowiedzi na tematy |
| `forum_chat` | Wiadomości chatboxa |
| `forum_pms` | Prywatne wiadomości |
| `forum_notifications` | Powiadomienia |
| `forum_tags` | Dostępne tagi |
| `forum_thread_tags` | Powiązania tagów z tematami |
| `forum_settings` | Ustawienia forum |
| `forum_events` | Wydarzenia kalendarza |
| `forum_todo` | Zadania TODO |

---

# Plany rozwoju

Projekt nie będzie już przez nas rozwijany. 
Dla chętnych możliwe kierunki dalszej rozbudowy obejmują:

- [ ] Rozbudowa systemu BOT.
- [ ] Automatyczna moderacja AI-lite.
- [ ] Rozszerzenie systemu raportowania treści.
- [ ] Rozbudowa panelu administracyjnego.
- [ ] Rozbudowa systemu reputacji.
- [ ] Więcej interaktywnych funkcji społecznościowych.
- [ ] Dalsza optymalizacja wydajności.
- [ ] Ujednolicenie interfejsu wszystkich podstron.
- [ ] Rozbudowa systemu powiadomień.
- [ ] Dalsze usprawnienia bezpieczeństwa.

---

# Autorzy

- **Maciej "D4NTE" W.**
- **brvtalhvh**
- **Shabaddy**

Projekt rozwijany był dla platformy **uDantego.pl**.

Zezwalamy na korzystanie z kodu silnika w pełni ;)

> Nie zezwalam na kopiowanie, rozpowszechnianie ani wykorzystywanie mojego kodu bez wcześniejszej zgody autora.

---

*© uDantego.pl – uDantego Forum Engine. All rights reserved.*
