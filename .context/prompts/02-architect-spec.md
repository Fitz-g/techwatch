React est en 18.2. Note préalable : **React 19 est disponible** — l'upgrade est faisable mais hors scope de cette tâche de scraping, à traiter séparément.

---

# Spécifications Techniques — TechWatch Scraper Hacker News

---

## 1. Architecture — Classes et responsabilités

L'architecture suit le **principe de responsabilité unique** avec une séparation stricte en 4 couches.

```
┌─────────────────────────────────────────────────────┐
│                   QUEUE LAYER                       │
│   ScrapeHackerNewsJob                               │
│   Orchestrateur uniquement — pas de logique métier  │
└────────────────────┬────────────────────────────────┘
                     │ délègue à
┌────────────────────▼────────────────────────────────┐
│                  SERVICE LAYER                      │
│   HackerNewsScrapeService                           │
│   Orchestre le flux complet de scraping             │
└──────┬─────────────────────────────────┬────────────┘
       │ appelle                         │ appelle
┌──────▼──────────┐            ┌─────────▼──────────────┐
│  API LAYER      │            │   REPOSITORY LAYER     │
│  HackerNews     │            │   ArticleRepository    │
│  ApiClient      │            │   Persistence SQLite   │
└─────────────────┘            └────────────────────────┘
```

### Détail des classes

| Classe | Namespace | Rôle unique |
|---|---|---|
| `ScrapeHackerNewsJob` | `App\Jobs` | Déclenche le service, gère les retries queue |
| `HackerNewsScrapeService` | `App\Services` | Orchestre : récupère → filtre → persiste |
| `HackerNewsApiClient` | `App\Services\HackerNews` | Tous les appels HTTP vers l'API HN |
| `HackerNewsStoryMapper` | `App\Services\HackerNews` | Transforme la réponse API → DTO |
| `StoryData` | `App\DTOs` | DTO immuable représentant une story brute |
| `ArticleRepository` | `App\Repositories` | Upsert, lookup par `external_id`, comptage |
| `HackerNewsApiException` | `App\Exceptions` | Erreur réseau ou réponse invalide de l'API |
| `ScrapingResult` | `App\DTOs` | DTO retourné par le service : créés / ignorés / échoués |

### Interfaces à définir

- `ApiClientInterface` → implémentée par `HackerNewsApiClient` (testabilité, extensibilité future)
- `ArticleRepositoryInterface` → implémentée par `ArticleRepository`

---

## 2. Séquencement des appels API

L'API Hacker News Firebase est **publique, sans auth**, mais sans endpoint batch — chaque story est une requête individuelle.

### Étape 1 — Récupérer la liste des top stories
```
GET https://hacker-news.firebaseio.com/v0/topstories.json
→ Retourne un tableau de 500 IDs triés par score
→ On ne garde que les 50 premiers
```

### Étape 2 — Déduplication préalable (avant les 50 appels)
```
Extraire les 50 IDs
→ Interroger ArticleRepository : quels IDs existent déjà ?
→ Ne conserver que les IDs absents de la base
→ Objectif : éviter 50 requêtes HTTP inutiles
```

### Étape 3 — Récupérer les détails de chaque story nouvelle
```
Pour chaque ID nouveau :
  GET https://hacker-news.firebaseio.com/v0/item/{id}.json
  → Délai entre chaque requête : 100ms (respect de l'API)
  → Timeout par requête : 10s
```

### Étape 4 — Filtrage des stories non pertinentes
```
Exclure si :
  - type ≠ "story" (ask, job, poll)
  - url absente (stories sans lien externe)
  - title absent ou vide
  - score < 10 (filtre qualité minimal)
  - deleted = true ou dead = true
```

### Étape 5 — Mapping et persistance
```
Pour chaque story valide :
  HackerNewsStoryMapper → StoryData (DTO)
  ArticleRepository::upsert()  ← basé sur external_id, pas sur url
```

### Étape 6 — Retourner un ScrapingResult
```
ScrapingResult {
  fetched: int       // stories récupérées depuis l'API
  created: int       // nouveaux articles insérés
  skipped: int       // déjà en base
  filtered: int      // exclues par les règles métier
  failed: int        // erreurs réseau individuelles
  duration_ms: int
}
```

---

## 3. Gestion des erreurs et rate limiting

### Stratégie par niveau d'erreur

| Niveau | Type d'erreur | Comportement |
|---|---|---|
| **Fatal** | Étape 1 échoue (liste des IDs) | Relancer le Job entier — `failed()` logué |
| **Partiel** | Une story individuelle échoue | Logger + continuer les autres, comptabiliser dans `ScrapingResult.failed` |
| **Silencieux** | Story filtrée (type, score, dead) | Incrémenter `filtered`, ne pas logger |

### Rate limiting

L'API HN n'impose pas de limite documentée, mais les bonnes pratiques :

- **Délai inter-requêtes** : 100ms entre chaque appel item
- **Concurrence** : appels **séquentiels** uniquement (pas de parallélisme, pas de `Pool`)
- **User-Agent** : identifier l'app (`TechWatch/1.0`)
- **Timeout global du Job** : 5 minutes max (`$timeout = 300`)

### Retry policy du Job

```
$tries  = 3
$backoff = [60, 300, 900]   // 1min → 5min → 15min
```

Le retry ne retraite que les stories non encore persistées grâce à la déduplication par `external_id`.

### Codes HTTP à gérer

| Code | Action |
|---|---|
| `200` | Nominal |
| `null` body | Story supprimée — filtrer silencieusement |
| `429` | Attendre 60s, relancer (rare sur HN) |
| `5xx` | Exception — comptabiliser dans `failed` |
| Timeout | Exception — comptabiliser dans `failed` |

---

## 4. Stratégie de déduplication

### Clé de déduplication : `external_id`

L'URL **ne doit pas** être la clé de déduplication — une même URL peut apparaître dans plusieurs stories HN (repost). La clé primaire HN (`id`) est stable et unique.

### Champ `external_id` à ajouter à la table `articles`

```
articles.external_id  STRING  UNIQUE  NULLABLE
articles.external_source  STRING  (= "hacker_news")
```

Le champ `url` reste `UNIQUE` mais pour une contrainte différente : deux sources peuvent avoir la même URL. Ce design permet d'ajouter d'autres sources (dev.to, Lobsters) sans collision.

### Flux de déduplication

```
1. Charger les 50 IDs HN
2. SELECT external_id FROM articles WHERE external_id IN (...50 ids...) AND external_source = 'hacker_news'
3. Diff → IDs à fetcher = 50 IDs - IDs existants
4. Fetch uniquement les IDs manquants
5. Upsert avec updateOrCreate(external_id) pour gérer les race conditions (multi-worker)
```

### Gestion des mises à jour

Les stories HN peuvent voir leur score évoluer. **Hors scope v1.** À prévoir en v2 : un champ `hn_score` et une mise à jour périodique sur les articles récents (< 48h).

---

## 5. Points de vigilance

### Réseau et HTTP Client

- **Timeout explicite** : 10s connect + 30s read — ne jamais laisser sans limite
- **Retry HTTP** : ne pas retenter au niveau HTTP Client (laisser le Job gérer) — évite les doubles comptages
- **Réponse `null`** : l'API retourne `null` pour les items supprimés, ne pas lever d'exception
- **JSON malformé** : valider la structure minimale avant le mapping (champs `id`, `title`, `type`)

### Base de données

- **Transactions** : chaque upsert dans une transaction individuelle — un échec ne rollback pas les autres
- **N+1 sur le check de déduplication** : un seul `WHERE IN` pour les 50 IDs, jamais 50 requêtes SELECT
- **SQLite en production** : SQLite supporte mal la concurrence en écriture — si multi-worker queue, passer sur `WAL mode`

### Job et Queue

- **Idempotence** : le Job peut tourner plusieurs fois sans créer de doublons (garanti par `external_id UNIQUE`)
- **Chevauchement de Jobs** : si un Job tourne encore quand le suivant est dispatché → utiliser `WithoutOverlapping` middleware sur le Job
- **Mémoire** : ne jamais charger 500 stories en mémoire — traiter par chunks de 50

### Données métier

- **Stories sans URL** : les "Ask HN" et "Tell HN" n'ont pas de `url` — les ignorer ou créer un type `discussion`
- **Encoding** : certains titres HN contiennent des caractères Unicode — s'assurer que la colonne `title` est `utf8mb4` (non critique sur SQLite)
- **Dates** : `time` dans l'API HN est un timestamp Unix — convertir en `datetime` côté mapper

---

## 6. Tests à prévoir

### Tests unitaires

| Classe | Ce qu'on teste |
|---|---|
| `HackerNewsStoryMapper` | Mapping nominal, champs manquants, `null` body, timestamp Unix → Carbon |
| `HackerNewsScrapeService` | Logique de filtrage (score < 10, type job, dead = true), déduplication, comptage dans `ScrapingResult` |
| `ArticleRepository` | Upsert crée un article, upsert ne duplique pas, lookup par `external_id` |

### Tests de feature (avec base de test SQLite en mémoire)

| Scénario | Ce qu'on vérifie |
|---|---|
| Scraping nominal (50 stories, 0 en base) | 50 articles créés |
| Scraping avec 30 déjà en base | 20 créés, 30 skippés, 0 requêtes HTTP pour les 30 |
| API retourne `null` sur 5 stories | `ScrapingResult.filtered` = 5, pas d'exception |
| API timeout sur 2 stories | `ScrapingResult.failed` = 2, les autres sont persistées |
| Job relancé après échec partiel | Pas de doublons en base |

### Mocking

- `HackerNewsApiClient` doit être mockable via son interface `ApiClientInterface`
- Fournir des **fixtures JSON** pour les réponses API (topstories, item nominal, item null, item "ask")
- Ne jamais appeler l'API réelle dans les tests

---

## 7. Base de données — Tables et modifications nécessaires

### Table `articles` — migrations additionnelles

La table existe déjà. **2 nouvelles colonnes à ajouter via une migration séparée** :

```
external_id      STRING   NULLABLE   — ID de la story chez la source (ex: "12345678")
external_source  STRING   NULLABLE   — Identifiant de la source (ex: "hacker_news")
hn_score         INTEGER  NULLABLE   — Score HN au moment du scraping (réservé v2)
```

**Index à ajouter :**
```
UNIQUE (external_id, external_source)   — clé de déduplication principale
INDEX  (external_source)                — filtrage par source
```

### Table `scrape_logs` — nouvelle table

Traçabilité de chaque exécution du Job.

| Colonne | Type | Description |
|---|---|---|
| `id` | bigint PK | — |
| `source` | string | `hacker_news` |
| `started_at` | timestamp | Début d'exécution |
| `finished_at` | timestamp nullable | Fin (null si crash) |
| `status` | string | `success` / `partial` / `failed` |
| `articles_created` | integer | — |
| `articles_skipped` | integer | — |
| `articles_filtered` | integer | — |
| `articles_failed` | integer | — |
| `error_message` | text nullable | Message si `failed` |
| `created_at` | timestamp | — |

Cette table permet de surveiller la santé du scraper sans aller dans les logs applicatifs.

### Vue d'ensemble des dépendances entre tables

```
scrape_logs   (indépendante — traçabilité uniquement)
      │
articles      (external_id + external_source identifient la source)
      │
      └── jobs  (Laravel queue — déjà existante)
```

---

## Synthèse des décisions d'architecture

| Décision | Justification |
|---|---|
| Appels séquentiels, pas parallèles | Respect de l'API, simplicité, pas de race condition |
| Déduplication par `external_id` avant les appels HTTP | Économie de requêtes réseau à chaque run |
| DTO `StoryData` immuable | Isolation du mapping, testabilité du mapper |
| `scrape_logs` séparée des `articles` | Séparation monitoring / données métier |
| Interface sur `ApiClient` | Permet le mock en test sans toucher au code de production |
| Transaction individuelle par upsert | Résilience partielle — un échec n'annule pas le lot |