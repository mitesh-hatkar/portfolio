"""
Document Intelligence API
FastAPI application for academic manuscript analysis.
"""

from fastapi import FastAPI, UploadFile, File, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
from typing import Optional
import time

app = FastAPI(
    title="Document Intelligence API",
    description="Manuscript analysis: word count, readability, language detection, structure checks.",
    version="1.0.0",
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)


# --- Models ---

class ReadabilityResult(BaseModel):
    flesch_reading_ease: float
    flesch_kincaid_grade: float
    interpretation: str


class StructureResult(BaseModel):
    has_abstract: bool
    has_references: bool
    has_keywords: bool
    has_methodology: bool
    missing_sections: list[str]


class AnalysisResult(BaseModel):
    word_count: int
    sentence_count: int
    paragraph_count: int
    language: str
    readability: ReadabilityResult
    structure: StructureResult
    ai_readiness_score: float
    ai_readiness_label: str
    processing_time_ms: float


class HealthResponse(BaseModel):
    status: str
    version: str


# --- Analyzers ---

def count_words(text: str) -> int:
    """Count words after normalizing whitespace."""
    words = text.split()
    return len(words)


def count_sentences(text: str) -> int:
    """Count sentences by terminal punctuation."""
    import re
    sentences = re.split(r'[.!?]+', text)
    return len([s for s in sentences if s.strip()])


def count_paragraphs(text: str) -> int:
    """Count paragraphs by double newlines."""
    paragraphs = text.split('\n\n')
    return len([p for p in paragraphs if p.strip()])


def detect_language(text: str) -> str:
    """Simple language detection based on common words."""
    sample = text[:2000].lower()
    lang_markers = {
        'en': ['the', 'and', 'of', 'to', 'in', 'is', 'for', 'that', 'was', 'with'],
        'ja': ['の', 'に', 'は', 'を', 'た', 'が', 'で', 'て', 'と', 'し'],
        'ko': ['의', '를', '이', '에', '한', '는', '가', '하', '을', '들'],
        'zh': ['的', '了', '在', '是', '我', '有', '和', '就', '不', '人'],
        'pt': ['de', 'que', 'não', 'uma', 'para', 'com', 'os', 'por', 'mais', 'como'],
    }

    scores = {}
    for lang, markers in lang_markers.items():
        scores[lang] = sum(1 for m in markers if m in sample)

    return max(scores, key=scores.get) if scores else 'unknown'


def compute_readability(text: str) -> ReadabilityResult:
    """Compute Flesch-Kincaid readability metrics."""
    words = text.split()
    sentences = count_sentences(text)
    syllables = sum(count_syllables(w) for w in words)

    if sentences == 0 or len(words) == 0:
        return ReadabilityResult(
            flesch_reading_ease=0.0,
            flesch_kincaid_grade=0.0,
            interpretation="Insufficient text",
        )

    # Flesch Reading Ease
    fre = 206.835 - 1.015 * (len(words) / sentences) - 84.6 * (syllables / len(words))

    # Flesch-Kincaid Grade Level
    fkg = 0.39 * (len(words) / sentences) + 11.8 * (syllables / len(words)) - 15.59

    fre = round(max(0, min(100, fre)), 1)
    fkg = round(max(0, fkg), 1)

    if fkg >= 16:
        interp = "Advanced academic level"
    elif fkg >= 13:
        interp = "College graduate level"
    elif fkg >= 9:
        interp = "College level"
    elif fkg >= 6:
        interp = "High school level"
    else:
        interp = "Easy to read"

    return ReadabilityResult(
        flesch_reading_ease=fre,
        flesch_kincaid_grade=fkg,
        interpretation=interp,
    )


def count_syllables(word: str) -> int:
    """Estimate syllable count for English words."""
    word = word.lower().strip('.,!?;:')
    if len(word) <= 3:
        return 1
    vowels = 'aeiouy'
    count = 0
    prev_vowel = False
    for char in word:
        is_vowel = char in vowels
        if is_vowel and not prev_vowel:
            count += 1
        prev_vowel = is_vowel
    if word.endswith('e'):
        count -= 1
    return max(1, count)


def check_structure(text: str, required_sections: Optional[list[str]] = None) -> StructureResult:
    """Check for presence of key manuscript sections."""
    lower_text = text.lower()

    default_sections = {
        'abstract': ['abstract', 'summary'],
        'references': ['references', 'bibliography', 'works cited'],
        'keywords': ['keywords', 'key words', 'index terms'],
        'methodology': ['methodology', 'methods', 'materials and methods', 'experimental'],
    }

    results = {}
    missing = []

    for section, markers in default_sections.items():
        found = any(marker in lower_text for marker in markers)
        results[section] = found
        if not found:
            missing.append(section)

    return StructureResult(
        has_abstract=results.get('abstract', False),
        has_references=results.get('references', False),
        has_keywords=results.get('keywords', False),
        has_methodology=results.get('methodology', False),
        missing_sections=missing,
    )


def compute_ai_readiness(word_count: int, readability: ReadabilityResult, structure: StructureResult) -> tuple[float, str]:
    """
    Compute an AI-readiness score (0.0 to 1.0).
    Higher scores mean the manuscript is more likely to benefit from AI-assisted editing.
    """
    score = 0.5  # Baseline

    # Long documents are harder to review manually
    if word_count > 8000:
        score += 0.1
    elif word_count < 1000:
        score -= 0.1

    # Low readability increases need for editing
    if readability.flesch_reading_ease < 30:
        score += 0.15
    elif readability.flesch_reading_ease > 60:
        score -= 0.1

    # Missing sections increase editing need
    missing_count = len(structure.missing_sections)
    score += missing_count * 0.08

    score = round(max(0.0, min(1.0, score)), 2)

    if score >= 0.75:
        label = "Heavy editing recommended"
    elif score >= 0.5:
        label = "Moderate editing recommended"
    elif score >= 0.25:
        label = "Light editing recommended"
    else:
        label = "Minimal editing needed"

    return score, label


def extract_text_from_upload(content: bytes, filename: str) -> str:
    """Extract text content from uploaded file (demo: treats as plain text)."""
    # In production: use python-docx for .docx, PyPDF2 for .pdf, etc.
    try:
        return content.decode('utf-8', errors='ignore')
    except Exception:
        return content.decode('latin-1', errors='ignore')


# --- Endpoints ---

@app.get("/api/v1/health", response_model=HealthResponse)
async def health_check():
    return HealthResponse(status="healthy", version="1.0.0")


@app.post("/api/v1/analyze", response_model=AnalysisResult)
async def analyze_manuscript(file: UploadFile = File(...)):
    """Analyze a single manuscript file."""
    start = time.time()

    if not file.filename:
        raise HTTPException(status_code=400, detail="No file provided.")

    content = await file.read()
    text = extract_text_from_upload(content, file.filename)

    if len(text.strip()) < 50:
        raise HTTPException(status_code=422, detail="Document too short for meaningful analysis.")

    wc = count_words(text)
    sc = count_sentences(text)
    pc = count_paragraphs(text)
    lang = detect_language(text)
    readability = compute_readability(text)
    structure = check_structure(text)
    ai_score, ai_label = compute_ai_readiness(wc, readability, structure)

    elapsed_ms = round((time.time() - start) * 1000, 2)

    return AnalysisResult(
        word_count=wc,
        sentence_count=sc,
        paragraph_count=pc,
        language=lang,
        readability=readability,
        structure=structure,
        ai_readiness_score=ai_score,
        ai_readiness_label=ai_label,
        processing_time_ms=elapsed_ms,
    )


@app.post("/api/v1/analyze/batch")
async def analyze_batch(files: list[UploadFile] = File(...)):
    """Analyze multiple manuscripts in a single request."""
    if len(files) > 10:
        raise HTTPException(status_code=400, detail="Maximum 10 files per batch.")

    results = []
    for file in files:
        content = await file.read()
        text = extract_text_from_upload(content, file.filename or "unknown")

        if len(text.strip()) < 50:
            results.append({"filename": file.filename, "error": "Too short for analysis"})
            continue

        wc = count_words(text)
        sc = count_sentences(text)
        pc = count_paragraphs(text)
        lang = detect_language(text)
        readability = compute_readability(text)
        structure = check_structure(text)
        ai_score, ai_label = compute_ai_readiness(wc, readability, structure)

        results.append({
            "filename": file.filename,
            "word_count": wc,
            "sentence_count": sc,
            "language": lang,
            "readability_grade": readability.flesch_kincaid_grade,
            "ai_readiness_score": ai_score,
            "ai_readiness_label": ai_label,
        })

    return {"results": results, "total": len(results)}


if __name__ == "__main__":
    import uvicorn
    uvicorn.run(app, host="0.0.0.0", port=8003)
