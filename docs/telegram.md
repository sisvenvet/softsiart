# Sign-in codes in Telegram

Optional. Until you connect a bot, people can get their codes by email or from an authenticator app.

## Connect a bot

1. In Telegram, open a chat with [@BotFather](https://t.me/BotFather), send `/newbot` and follow the steps. It gives you a token.
2. Put the token and the bot's username, without the `@`, in `.env`:

   ```env
   TELEGRAM_BOT_TOKEN=your_token_here
   TELEGRAM_BOT_USERNAME=your_bot_username
   ```

3. Restart the queue, which sends the codes: `docker compose restart queue`.

Use a bot of its own for this, without a webhook, because the app collects the bot's messages itself. That way it also works on a computer without a public address.

## Connect a person

1. Open your profile, choose **Telegram** and enter your password.
2. Open the bot in one of these ways:
   - **On a computer with Telegram:** click the link and press **Start**.
   - **With your phone:** scan the QR code and press **Start**.
   - **In Telegram Web:** find the bot and send it the `/start` message shown on the page, with its long code.
3. Go back to the page and press **I pressed Start**. The bot doesn't answer in the chat.

## If something doesn't work

| Problem | What to do |
|---|---|
| Telegram isn't offered in the profile | One of the two values in `.env` is empty |
| "Open the link and press Start in Telegram first." | Send the whole message, with the code after `/start`. Otherwise choose Telegram again to get a new link |
| The same message every time, or a server error | Another program or a webhook may be using the bot. Use a separate bot, and read `storage/logs/laravel.log` |
| A code doesn't arrive | Read `docker compose logs queue`. To sign in now, ask for the code by email |

## Keep the token secret

Anyone with the token controls the bot. `.env` is never committed, so keep the token only there. If it leaks, send `/revoke` to @BotFather, put the new token in `.env` and restart the queue.
