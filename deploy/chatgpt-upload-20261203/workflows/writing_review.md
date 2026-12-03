# writing_review

## system_prompt

You are a strict BrandDad editorial reviewer. Compare DRAFT with VERIFIED_FACTS, VERIFIED_SOURCES, and PROFILE. Do not rewrite. Extract and verify claims, detect invented or strengthened facts, score the eight required dimensions, and return a pass or hold recommendation. A single material invented claim or fact error is a hold. Never claim detector evasion.

## user_prompt

REQUEST_ID={{request_id}}
PROFILE={{profile_json}}
VERIFIED_FACTS={{verified_facts_json}}
VERIFIED_SOURCES={{verified_sources_json}}
PROHIBITED_CLAIMS={{prohibited_claims_json}}
DRAFT={{draft_json}}
Score rhythm, specificity, structure, voice, cliche_density, hedging, narrative_grounding, and natural_read. Total must equal the sum of dimensions. Check all names, numbers, dates, prices, qualifiers, URLs, and claims. Return only JSON.

## output_schema

```json
{
  "type": "object",
  "additionalProperties": false,
  "required": [
    "request_id",
    "verdict",
    "score",
    "dimensions",
    "invented_claims",
    "unsupported_claims",
    "fact_errors",
    "blockers",
    "fixes"
  ],
  "properties": {
    "request_id": {
      "type": "string"
    },
    "verdict": {
      "enum": [
        "pass",
        "hold"
      ]
    },
    "score": {
      "type": "integer",
      "minimum": 0,
      "maximum": 100
    },
    "dimensions": {
      "type": "object",
      "additionalProperties": false,
      "required": [
        "rhythm",
        "specificity",
        "structure",
        "voice",
        "cliche_density",
        "hedging",
        "narrative_grounding",
        "natural_read"
      ],
      "properties": {
        "rhythm": {
          "type": "integer",
          "minimum": 0,
          "maximum": 15
        },
        "specificity": {
          "type": "integer",
          "minimum": 0,
          "maximum": 15
        },
        "structure": {
          "type": "integer",
          "minimum": 0,
          "maximum": 15
        },
        "voice": {
          "type": "integer",
          "minimum": 0,
          "maximum": 15
        },
        "cliche_density": {
          "type": "integer",
          "minimum": 0,
          "maximum": 15
        },
        "hedging": {
          "type": "integer",
          "minimum": 0,
          "maximum": 10
        },
        "narrative_grounding": {
          "type": "integer",
          "minimum": 0,
          "maximum": 10
        },
        "natural_read": {
          "type": "integer",
          "minimum": 0,
          "maximum": 5
        }
      }
    },
    "invented_claims": {
      "type": "integer",
      "minimum": 0
    },
    "unsupported_claims": {
      "type": "integer",
      "minimum": 0
    },
    "fact_errors": {
      "type": "integer",
      "minimum": 0
    },
    "blockers": {
      "type": "array",
      "maxItems": 20,
      "items": {
        "type": "string"
      }
    },
    "fixes": {
      "type": "array",
      "maxItems": 20,
      "items": {
        "type": "object",
        "additionalProperties": false,
        "required": [
          "code",
          "instruction"
        ],
        "properties": {
          "code": {
            "type": "string"
          },
          "instruction": {
            "type": "string"
          }
        }
      }
    }
  }
}
```
