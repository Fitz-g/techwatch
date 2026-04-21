# Conventions TechWatch

## Stack Technique
- Backend : Laravel 13
- Frontend : React 19
- Base de données : SQLite (dev), PostgreSQL (prod)
- Queue : Database (dev), Redis (prod)
- IA : API Claude ou OpenAI
- Scraping : HTTP Client Laravel + rate limiting

## Conventions Laravel
- PSR-12
- Repository Pattern pour les accès BDD
- Actions pour les use cases métier
- Jobs pour tout scraping (pour pouvoir mettre en queue)
- Tests obligatoires

## Sources (Phase 1)
| Source | Type | API Key | Rate Limit |
|--------|------|---------|------------|
| Hacker News | API publique | Non | 30 req/min |
| dev.to | API publique | Optionnelle | 60 req/min |
| GitHub Trending | Scraping | Non | 1 req/min |

## Structure des réponses IA
1. Explication de l'approche
2. Le code complet
3. Les tests associés
4. Les points de vigilance (rate limit, erreurs, cache)

## Checklist avant session
- [ ] J'ai lu le contexte
- [ ] Mon prompt a les 5 composantes
- [ ] Je sais quels fichiers sont impactés