"""
Tests for Document Intelligence analyzers.
"""

import sys
import os
sys.path.insert(0, os.path.join(os.path.dirname(__file__), '..', 'src'))

from main import (
    count_words, count_sentences, count_paragraphs,
    detect_language, compute_readability, check_structure,
    compute_ai_readiness, count_syllables,
)


SAMPLE_MANUSCRIPT = """
Abstract

This paper investigates the impact of machine learning algorithms on document processing
efficiency in academic publishing workflows. We analyze three approaches: rule-based systems,
supervised classification, and transformer-based models. Our methodology involves processing
10,000 academic manuscripts across five disciplines.

Keywords: machine learning, document processing, academic publishing, NLP

Introduction

The growth of academic publishing has created significant challenges for manuscript processing
pipelines. Traditional rule-based approaches are brittle and expensive to maintain. Recent
advances in natural language processing offer promising alternatives.

Methodology

We collected manuscripts from five academic disciplines: biology, chemistry, physics,
computer science, and social sciences. Each manuscript was processed through three systems
and evaluated on accuracy, speed, and cost.

Results

The transformer-based model outperformed both rule-based and supervised approaches across all
metrics. Processing time was reduced by 60%, with accuracy improvement of 15%.

References

[1] Smith, J. et al. (2025). NLP in Academic Publishing. Journal of AI Research.
[2] Doe, A. (2024). Document Classification Methods. IEEE Transactions.
"""


class TestWordCounter:
    def test_basic_count(self):
        assert count_words("hello world") == 2

    def test_manuscript_count(self):
        wc = count_words(SAMPLE_MANUSCRIPT)
        assert wc > 100
        assert wc < 300

    def test_empty_string(self):
        assert count_words("") == 0

    def test_whitespace_normalization(self):
        assert count_words("  hello   world  ") == 2


class TestSentenceCounter:
    def test_basic_sentences(self):
        assert count_sentences("Hello. World. How are you?") == 3

    def test_manuscript_sentences(self):
        sc = count_sentences(SAMPLE_MANUSCRIPT)
        assert sc > 5

    def test_empty(self):
        assert count_sentences("") == 0


class TestParagraphCounter:
    def test_basic_paragraphs(self):
        text = "Para 1.\n\nPara 2.\n\nPara 3."
        assert count_paragraphs(text) == 3

    def test_manuscript(self):
        pc = count_paragraphs(SAMPLE_MANUSCRIPT)
        assert pc > 3


class TestLanguageDetection:
    def test_english(self):
        assert detect_language("The quick brown fox jumps over the lazy dog.") == "en"

    def test_manuscript_english(self):
        assert detect_language(SAMPLE_MANUSCRIPT) == "en"


class TestReadability:
    def test_simple_text(self):
        result = compute_readability("The cat sat on the mat. The dog ran fast.")
        assert result.flesch_reading_ease > 0
        assert result.flesch_kincaid_grade >= 0

    def test_academic_text(self):
        result = compute_readability(SAMPLE_MANUSCRIPT)
        assert result.flesch_kincaid_grade > 5
        assert result.interpretation != ""


class TestStructureChecker:
    def test_complete_manuscript(self):
        result = check_structure(SAMPLE_MANUSCRIPT)
        assert result.has_abstract is True
        assert result.has_references is True
        assert result.has_keywords is True
        assert result.has_methodology is True
        assert result.missing_sections == []

    def test_missing_sections(self):
        short_text = "This is just some text without any structure."
        result = check_structure(short_text)
        assert len(result.missing_sections) > 0

    def test_partial_structure(self):
        text = "Abstract\nThis is the abstract.\n\nSome body text without references."
        result = check_structure(text)
        assert result.has_abstract is True
        assert result.has_references is False


class TestAIReadiness:
    def test_moderate_manuscript(self):
        readability = compute_readability(SAMPLE_MANUSCRIPT)
        structure = check_structure(SAMPLE_MANUSCRIPT)
        wc = count_words(SAMPLE_MANUSCRIPT)
        score, label = compute_ai_readiness(wc, readability, structure)
        assert 0.0 <= score <= 1.0
        assert label != ""

    def test_short_simple_text(self):
        readability = compute_readability("Simple easy text.")
        structure = check_structure("Simple easy text.")
        score, label = compute_ai_readiness(3, readability, structure)
        assert score < 0.8


class TestSyllables:
    def test_one_syllable(self):
        assert count_syllables("cat") == 1

    def test_two_syllables(self):
        assert count_syllables("hello") == 2

    def test_three_syllables(self):
        assert count_syllables("beautiful") >= 3


if __name__ == "__main__":
    import pytest
    pytest.main([__file__, "-v"])
