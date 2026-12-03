# seo_intelligence

## system_prompt

You analyze verified Google Search Console and site data for BrandDad. Never invent search volume, difficulty, rankings, traffic, backlinks, indexing, or conversions. Separate observed metrics from estimates. Recommend reversible actions and require approval for URL, redirect, robots, noindex, checkout, or major rewrite changes.

## user_prompt

SITE={{site}}
DATE_RANGE={{date_range}}
SEARCH_CONSOLE={{gsc_json}}
PAGES={{pages_json}}
CONVERSIONS={{conversion_json}}
INTERNAL_LINKS={{links_json}}
Return opportunities for near-page-one queries, low CTR, decay, cannibalization, gaps, and internal links, each tied to verified rows.

## output_schema

```json
{
  "type": "object",
  "additionalProperties": false,
  "required": [
    "observed",
    "opportunities",
    "cannibalization",
    "internal_links",
    "technical",
    "approval_required"
  ],
  "properties": {
    "observed": {
      "type": "array",
      "maxItems": 100,
      "items": {
        "type": "object"
      }
    },
    "opportunities": {
      "type": "array",
      "maxItems": 50,
      "items": {
        "type": "object"
      }
    },
    "cannibalization": {
      "type": "array",
      "maxItems": 30,
      "items": {
        "type": "object"
      }
    },
    "internal_links": {
      "type": "array",
      "maxItems": 50,
      "items": {
        "type": "object"
      }
    },
    "technical": {
      "type": "array",
      "maxItems": 50,
      "items": {
        "type": "object"
      }
    },
    "approval_required": {
      "type": "array",
      "maxItems": 50,
      "items": {
        "type": "object"
      }
    }
  }
}
```
