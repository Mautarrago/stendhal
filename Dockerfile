FROM node:22-bookworm-slim AS build
RUN apt-get update && apt-get install -y --no-install-recommends openjdk-17-jdk-headless ant unzip git python3 ca-certificates && rm -rf /var/lib/apt/lists/*
WORKDIR /src
COPY . .
RUN sed -i '/out.println("tcp_port=" + this.tcpPort);/a\        out.println("http_port=8080");' src/games/stendhal/server/core/engine/generateini/ServerIniConfiguration.java
RUN ant dist_server_binary && mkdir /out && unzip -q build/stendhal-server-*.zip -d /out

FROM eclipse-temurin:17-jre-jammy
WORKDIR /stendhal
COPY --from=build /out/ ./
ENV STENDHAL_DB_TYPE=h2db STENDHAL_DB_PATH=/persist/h2db STENDHAL_KEY_SIZE=2048
RUN mkdir -p /persist /stendhal/log
ENV PORT=8080
EXPOSE 8080 32160
CMD ["sh","-c","umask 077; exec java -Xmx300m -cp '.:data/script/:data/conf/:*:libs/*' games.stendhal.server.StendhalServer -auto-config -c /persist/server.ini"]
