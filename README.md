# I'll Name This Later (A Game against procastination)

CSE470 project.

A browser game about beating procrastination. You are a procrastinator living in a pixel room. You plan tasks on your laptop, roll a d20 to see how the start goes, then play a short minigame while distractions try to pull you away.

## Team

| ID | Name |
|---|---|
| 24101673 | Ritika Akter |
| 23201463 | Saadmaan Al Naser |
| 23201482 | Maroof Abdullah |
| 23301191 | Sanjana Tahsin |

## What you can do

- Choose a procrastinator type, which sets your starting stats.
- Plan tasks into daily time blocks and record why you are putting each one off.
- Play technique cards before a roll, then clear the task in Beat Click, Focus Tuner or Memory Match.
- Level up, collect cards and gear, decorate your room and cheer on buddies.
- Read the built-in guide: a tutorial on first login, a note on your first visit to each place, and an (i) button to reopen help.

## How it helps with procrastination

It breaks work into one next step, asks you to name the reason for delaying, pairs that reason with a real study technique and practises returning to a task after a distraction. Winning a minigame does not do your real work for you, and the game is not a treatment for any condition.

## Built with

Laravel 12 (PHP), MySQL, plain JavaScript and CSS. Deployed on Vercel as a container (`vercel.json`, `Dockerfile.vercel`, `Caddyfile`).

Database settings and `APP_KEY` are set as environment variables in Vercel. `.env.example` lists the names. The deployment does not run migrations, so after adding one, run `php artisan migrate` against the live database.

## Class diagram

![Class diagram](docs/class_diagram.png)

[PDF version](docs/class_diagram.pdf)

## Project layout

| Path | What is in it |
|---|---|
| `app/Support`, `app/Services` | Game maths and game rules |
| `app/Models`, `app/Http` | Data classes, controllers and requests |
| `database` | Migrations and starting data |
| `resources/views/room.blade.php` | The one page of the game |
| `public` | Browser code, styles, fonts and pictures. Player-facing text is in `js/text.js` |
| `tests` | PHPUnit tests (`composer install`, then `php artisan test`) |
