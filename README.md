# comic_con_events_php

```mermaid
flowchart TD
    subgraph Client ["Client Layer (Web Browser)"]
        Browser["HTML / CSS Views & Forms<br/>(Session Cookie + PRG Pattern)"]
    end

    subgraph AppServer ["Application Layer (MAMP / Apache + PHP)"]
        Index["index.php<br/>(Session Router)"]
        Auth["login.php & logout.php<br/>(Auth & Session Management)"]
        Events["events.php<br/>(Browse & Transactional Sign-Up)"]
        Bookings["my_bookings.php<br/>(View & Cancel Bookings)"]
        DB["db.php<br/>(Shared PDO Connection)"]

        Index -->|Unauthenticated| Auth
        Index -->|Authenticated| Events
        Auth --> DB
        Events --> DB
        Bookings --> DB
    end

    subgraph Database ["Data Layer (MySQL / InnoDB: comic_con_event_booking)"]
        Users[("users<br/>(id, username, password_hash)")]
        EventsTbl[("events<br/>(id, title, event_date, capacity)")]
        Regs[("registrations<br/>(PK: user_id, event_id)")]

        Users ---|1:N| Regs
        EventsTbl ---|1:N| Regs
    end

    subgraph DevTools ["Local Setup & Seeding (CLI)"]
        Bash["hash_password.sh<br/>(Bcrypt Hash Generator)"]
        Seed["seed.sql<br/>(Initial Users & Events)"]
    end

    Browser <-->|"HTTP GET / POST<br/>(Ports 80 / 8888)"| Index
    Browser <-->|"HTTP GET / POST"| Auth
    Browser <-->|"HTTP GET / POST"| Events
    Browser <-->|"HTTP GET / POST"| Bookings

    DB <-->|"PDO / TCP<br/>(Ports 3306 / 8889)"| Database
    Bash -.->|Generates SQL| Seed
    Seed -.->|Populates| Database
```
