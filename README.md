# Cybersecurity awareness platform

A security awareness platform with a timed exam, phishing simulation, topic-based results and verifiable certificates, with all scoring enforced on the server.

[Case study](https://abdelrahman-alkhatib-production.up.railway.app/project-awareness-platform.html) | [Article](https://abdelrahman-alkhatib-production.up.railway.app/article-awareness-platform.html)

![Exam page with a timer, 18 of 18 questions answered, and a question about what a VPN does.](docs/aware-1.webp)

![Result page. 83 percent, passed, with topics ordered from weakest to strongest and an explanation for each question.](docs/aware-2.webp)

*The result starts with the weakest topic and explains every question.*

![Phishing inbox with eight messages. A message about changed bank details is judged correctly as phishing, with four reasons.](docs/aware-3.webp)

*The reasons appear after the first decision, so guessing twice does not help.*

## Problem statement

Awareness training is easy to skip, and an exam that trusts the browser is easy to manipulate. The first version sent the correct answers to the browser and accepted any score it returned.

## Objectives

- Teach through practice and immediate feedback.
- Explain the reasoning behind every answer.
- Guarantee the integrity of results.

## Key features

- 18-question exam drawn from 30 questions across six topics, with a server-side time limit
- Automatic saving of progress
- Phishing simulation with eight malicious and legitimate emails
- Results by topic that highlight areas to improve
- Certificates with a verification number
- Management overview that protects the privacy of small groups

## Technical architecture

1. **Account.** Registration and sign-in, with hashed passwords, a new session after sign-in and a pause after five wrong tries.
2. **Timed exam.** The server picks the questions and keeps the time. Late answers do not count.
3. **Phishing inbox.** Eight messages to judge. The first decision counts, then the explanation appears.
4. **Marking.** The server compares the saved answers and stores the result in SQLite or MySQL.
5. **Certificate.** A pass produces a certificate with a number that can be checked.

**Built with:** PHP, MySQL, SQLite, JavaScript, HTML and CSS

## Installation and usage

PHP 8.1 or newer with SQLite. MySQL or MariaDB is optional.

```
# Start the site
php -S 127.0.0.1:8108 -t public

# Run every test
php tests/run.php
```

Then open http://127.0.0.1:8108. On Windows, double-click `start.bat` (it also finds the PHP that comes with XAMPP). SQLite is used unless `AWARE_DB` is set, for example `mysql:host=127.0.0.1;dbname=aware` with `AWARE_DB_USER` and `AWARE_DB_PASSWORD`. Give someone the manager page with `php tools/make-manager.php EMAIL`.

## Results and testing

Complete training workflow with server-side scoring, verified by 23 automated tests on SQLite and MariaDB. 23 automated tests, with SQLite and with MariaDB.

### Security review of the first version

The first version calculated the score in the browser. It also sent the right answers with the questions, revealed which email addresses had accounts, and its forms could be sent from another website.

Each of these was later repaired, and each repair has a test that tries the old trick and expects it to fail.

### Phishing simulation

Four of the eight messages are genuine. Each one explains what gives it away or what makes it trustworthy, and all addresses use names reserved for examples.

### Secure implementation

Queries use prepared statements, text is escaped before it reaches a page, and only the public folder is served. Deleting an account removes its answers, results and certificates.

## Scope and limitations

- It sends no email, so a forgotten password cannot be reset.
- A public site would also need HTTPS and a proper web server.

## What I learned

- Client-side scoring cannot be trusted. Results must be calculated on the server.
- Sensitive data sent to the browser is exposed, even when the page does not display it.
- Effective awareness training includes legitimate emails as well as phishing.

## Origin

Completed project, later extended. All names, addresses and data in the examples are fictional.
