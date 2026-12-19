# syntax=docker/dockerfile:1.7
# TolBazar websites (Next.js standalone). One image per site and environment. Build context: web/.
#
#   docker build --build-arg APP=customer --build-arg MEDIA_ORIGIN=https://tolbazar.com \
#                --build-arg SITE_URL=https://tolbazar.com -t tolbazar-web-customer web/
#
# Build-time: MEDIA_ORIGIN (the Content-Security-Policy is computed when the site is built) and SITE_URL.
# Run time: API_URL (internal, e.g. http://prod-api:8000/api/v1; the browser never calls the API directly).
# Never set MEDIA_PROXY_TARGET for these images: it is a dev/test-only rewrite.

ARG NODE_IMAGE=node:22-alpine3.22

FROM ${NODE_IMAGE} AS build
ARG APP
ARG MEDIA_ORIGIN
ARG SITE_URL
RUN test -n "$APP" && test -n "$MEDIA_ORIGIN" || { echo "build args APP and MEDIA_ORIGIN are required" >&2; exit 1; }
ENV NEXT_TELEMETRY_DISABLED=1 CI=1 MEDIA_ORIGIN=${MEDIA_ORIGIN} SITE_URL=${SITE_URL}
RUN corepack enable
WORKDIR /web
COPY pnpm-lock.yaml pnpm-workspace.yaml package.json ./
RUN pnpm fetch --frozen-lockfile
COPY . .
RUN pnpm install --offline --frozen-lockfile --filter "@tolbazar/${APP}-web..." \
 && pnpm --filter "@tolbazar/${APP}-web" build
# Standalone output keeps the workspace layout (apps/<app>/server.js); static files go next to it.
RUN mkdir -p /out \
 && cp -r "apps/${APP}/.next/standalone/." /out/ \
 && mkdir -p "/out/apps/${APP}/.next" \
 && cp -r "apps/${APP}/.next/static" "/out/apps/${APP}/.next/static" \
 && cp -r "apps/${APP}/public" "/out/apps/${APP}/public"

FROM ${NODE_IMAGE} AS runtime
ARG APP
ENV NODE_ENV=production NEXT_TELEMETRY_DISABLED=1 PORT=3000 HOSTNAME=0.0.0.0 TOLBAZAR_APP=${APP}
WORKDIR /app
COPY --from=build --chown=node:node /out ./
USER node
EXPOSE 3000
CMD ["sh", "-c", "exec node apps/$TOLBAZAR_APP/server.js"]
HEALTHCHECK --interval=15s --timeout=5s --start-period=15s --retries=3 \
    CMD node -e "fetch('http://127.0.0.1:3000/robots.txt').then(r=>process.exit(r.ok?0:1)).catch(()=>process.exit(1))"
