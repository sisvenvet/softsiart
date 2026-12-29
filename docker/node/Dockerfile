FROM node:24-slim

# The volumes for these folders take over this ownership, so npm can write to them.
RUN mkdir -p /app/node_modules /app/.next && chown -R node:node /app

USER node
WORKDIR /app
CMD ["sh", "-c", "npm ci && npm run dev"]
