FROM node:22-alpine

WORKDIR /var/www/html

COPY --chown=node:node package.json package-lock.json .npmrc ./
RUN mkdir -p /var/www/html/node_modules \
    && chown -R node:node /var/www/html

USER node
RUN npm ci --no-audit

EXPOSE 5173

CMD ["npm", "run", "dev", "--", "--host", "0.0.0.0"]
