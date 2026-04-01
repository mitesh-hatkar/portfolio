# Document Intelligence API

> A Python FastAPI service for academic manuscript analysis: word counting, readability scoring, language detection, structural quality checks, and AI-readiness assessment.

## Architecture

```
src/
  main.py                — FastAPI application entry point
  analyzers/
    word_counter.py      — Word/sentence/paragraph counting
    readability.py       — Flesch-Kincaid readability scoring
    structure_checker.py — Structural quality checks
    language_detector.py — Language detection
  models/
    schemas.py           — Pydantic request/response models
  utils/
    text_extractor.py    — Extract text from PDF/DOCX/TEX
tests/
  test_analyzers.py      — Unit tests
```

## Key Features

1. **Word Count** — accurate word/sentence/paragraph counting with format normalization
2. **Readability Score** — Flesch-Kincaid grade level and reading ease
3. **Language Detection** — identifies primary language of the manuscript
4. **Structure Checks** — verifies presence of abstract, references, keywords, etc.
5. **AI-Readiness Score** — composite score predicting need for human editing
6. **Batch API** — process multiple documents in one request

## Running

```bash
cd src
pip install -r ../requirements.txt
uvicorn main:app --reload --port 8003

# Run tests
cd tests
pytest test_analyzers.py -v
```

## API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/v1/analyze` | Analyze a single manuscript |
| POST | `/api/v1/analyze/batch` | Analyze multiple manuscripts |
| GET | `/api/v1/health` | Health check |

## Sample Response

```json
{
  "word_count": 5432,
  "sentence_count": 287,
  "paragraph_count": 42,
  "language": "en",
  "readability": {
    "flesch_reading_ease": 42.3,
    "flesch_kincaid_grade": 14.2,
    "interpretation": "College graduate level"
  },
  "structure": {
    "has_abstract": true,
    "has_references": true,
    "has_keywords": false,
    "has_methodology": true,
    "missing_sections": ["keywords"]
  },
  "ai_readiness_score": 0.72,
  "ai_readiness_label": "Moderate editing recommended"
}
```
