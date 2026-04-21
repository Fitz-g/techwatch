# Sources TechWatch

## Hacker News (API publique)
- Endpoint: https://hacker-news.firebaseio.com/v0/
- Points: topstories, newstories, item/{id}
- Limites: ~30 req/min avant rate limit
- Format: JSON

## dev.to (API)
- Endpoint: https://dev.to/api/
- Points: /articles
- Paramètres: ?top=7, ?tag=php
- Nécessite API key pour plus de requêtes

## GitHub Trending (Scraping)
- URL: https://github.com/trending
- Attention: Scraping peut casser si structure HTML change
- Cache obligatoire