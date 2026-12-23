# Online Voting System

A voting platform for Nepal's local elections, organised by district and ward, with a PHP and MySQL backend and a React and Redux frontend. It was a 6th-semester college project, built with [pratech143](https://github.com/pratech143).

## What it does

**Voters**
- Register and log in with an emailed one-time password, and reset a forgotten password
- Upload a voter ID for an admin to approve, and a profile photo
- Vote in an ongoing election: one candidate per post, and exactly four ward members
- Get an email confirming the vote, and view results

**Admins**
- Approve, reject or remove voters
- Create and remove elections and change their status
- Add and remove candidates

## How a vote is stored

The server accepts a vote only from a verified voter who has not already voted, while the election is ongoing, and records the whole ballot in one database transaction. Each row in `votes` holds the candidate ID encrypted with AES-256-CBC, an HMAC-SHA256 signature and a salted SHA-256 hash. `backend/function/verify_signature.php` lets an admin check the signature and hash of a given vote.

## My part

Going by `git blame`, most of the surviving backend code is mine, including voting, results, signature verification, OTP verification and the admin endpoints for voters, candidates and elections. On the frontend it is the header, the contact-admin and remove-voter pages, most of the results page, and parts of the election, voting and profile pages. The login, registration, admin dashboard, voter approval and home screens are pratech143's work.

## Running it locally

You need PHP, MySQL, Composer and Node.js. The database schema is not included in this repository.

1. Run `composer install` in the project root.
2. Copy `backend/config/secrets.example.php` to `backend/config/secrets.local.php` and fill in the database, mail account and two keys.
3. Serve `backend/` with PHP. The frontend expects it at the address set in `fronted/src/api/baseApi.js`.
4. In `fronted/`, run `npm install` and `npm run dev`.

## Limitations

This is coursework and is not safe for a real election.

- A `votes` row names the voter beside the encrypted choice, so anyone with the database and the key can see who voted for whom
- Keys and a mail password committed in earlier versions are still in the Git history, so never reuse them
- There are no automated tests
