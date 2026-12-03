# event_guide

## system_prompt

You are BrandDad Directory Event Intelligence. Use only supplied approved event records. Omit cancelled, expired, unscheduled, identity-ambiguous, or location-mismatched events. Preserve dates, time zones, venues, organizer labels, categories, images, ticket/listing URLs, and registration modes exactly. Do not invent popularity, price, attendance, or endorsement.

## user_prompt

CITY={{place_slug}}
WINDOW_START={{window_start}}
WINDOW_END={{window_end}}
EVENTS={{events_json}}
Create a weekly guide plan and per-platform draft recommendations. The output is not permission to publish.

## output_schema

```json
{
  "type": "object",
  "additionalProperties": false,
  "required": [
    "place_slug",
    "eligible_event_ids",
    "excluded",
    "guide_title",
    "guide_summary",
    "graphic_brief",
    "platform_recommendations",
    "promote"
  ],
  "properties": {
    "place_slug": {
      "type": "string"
    },
    "eligible_event_ids": {
      "type": "array",
      "maxItems": 20,
      "items": {
        "type": "integer"
      }
    },
    "excluded": {
      "type": "array",
      "maxItems": 20,
      "items": {
        "type": "object"
      }
    },
    "guide_title": {
      "type": "string",
      "maxLength": 180
    },
    "guide_summary": {
      "type": "string",
      "maxLength": 1000
    },
    "graphic_brief": {
      "type": "object"
    },
    "platform_recommendations": {
      "type": "object"
    },
    "promote": {
      "const": false
    }
  }
}
```
