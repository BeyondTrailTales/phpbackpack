# Backpack Management API Documentation

## Overview

The Backpack Management system introduces a new backpack-centric workflow to BeyondTrailTales. Users can now create reusable backpack configurations that can be applied to multiple trips, replacing the old trip-specific packing lists.

## Database Schema

### Core Tables

#### `backpack_templates`
System and user-created templates for different hiking scenarios.
```sql
- id (INT, PRIMARY KEY)
- name (VARCHAR)
- description (TEXT)
- type (ENUM: day-hike, weekend, multi-day, ultralight, winter, custom)
- difficulty (ENUM: beginner, intermediate, advanced)
- target_weight (DECIMAL) - in grams
- is_system_template (BOOLEAN)
- created_by (INT, FK to users)
- created_at, updated_at (TIMESTAMP)
```

#### `backpack_configurations`
User's personal backpack setups.
```sql
- id (INT, PRIMARY KEY)
- user_id (INT, FK to users)
- name (VARCHAR)
- type (ENUM: day-hike, weekend, multi-day, ultralight, winter, custom)
- template_id (INT, FK to backpack_templates, nullable)
- total_weight (DECIMAL) - in grams
- total_items (INT)
- is_template (BOOLEAN) - user can create templates
- is_public (BOOLEAN) - share with community
- last_used (TIMESTAMP, nullable)
- created_at, updated_at (TIMESTAMP)
```

#### `backpack_sections`
Visual sections of a backpack for organization.
```sql
- id (INT, PRIMARY KEY)
- backpack_id (INT, FK to backpack_configurations)
- section_type (ENUM: topLid, mainBody, frontPocket, sidePockets, bottom)
- name (VARCHAR) - customizable display name
- capacity_percentage (INT) - percentage of total backpack
- max_weight (DECIMAL, nullable) - weight limit for section
- color (VARCHAR) - hex color for UI
- sort_order (INT)
- created_at (TIMESTAMP)
```

#### `backpack_items`
Items within backpack sections.
```sql
- id (INT, PRIMARY KEY)
- backpack_id (INT, FK to backpack_configurations)
- section_id (INT, FK to backpack_sections)
- gear_id (INT, FK to gear, nullable) - reference to user's gear
- custom_item_name (VARCHAR, nullable) - for items not in gear box
- category (ENUM: shelter, sleep_system, cooking, clothing, etc.)
- weight (DECIMAL) - in grams
- quantity (INT)
- is_packed (BOOLEAN)
- is_worn (BOOLEAN) - worn items don't count toward pack weight
- sort_order (INT)
- notes (TEXT, nullable)
- created_at, updated_at (TIMESTAMP)
```

#### `trips` (Updated)
Added backpack integration.
```sql
- backpack_id (INT, FK to backpack_configurations, nullable)
```

## API Endpoints

### Backpack Management

#### `GET /api/v1/backpacks`
Get user's backpack configurations.

**Query Parameters:**
- `type` (optional): Filter by backpack type
- `include_items` (boolean): Include items and sections in response

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Weekend Warriors Pack",
      "type": "weekend",
      "total_weight": 8500,
      "total_items": 12,
      "last_used": "2025-07-15T10:30:00Z",
      "sections": [...],
      "items": [...], // if include_items=true
      "stats": {
        "total_weight": 8500,
        "base_weight": 7200,
        "packed_items": 8,
        "packing_progress": 67
      }
    }
  ]
}
```

#### `GET /api/v1/backpacks/{id}`
Get specific backpack with full details.

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Weekend Warriors Pack",
    "type": "weekend",
    "template_id": 2,
    "sections": [
      {
        "id": 1,
        "section_type": "topLid",
        "name": "Top Lid",
        "capacity_percentage": 15,
        "color": "#3b82f6",
        "sort_order": 1
      }
    ],
    "items": [
      {
        "id": 1,
        "section_id": 1,
        "gear_id": 5,
        "item_name": "First Aid Kit",
        "category": "first_aid",
        "weight": 200,
        "quantity": 1,
        "is_packed": true,
        "section_type": "topLid",
        "section_color": "#3b82f6"
      }
    ],
    "stats": {
      "total_items": 12,
      "total_weight": 8500,
      "base_weight": 7200,
      "packed_items": 8,
      "packed_weight": 6800,
      "packing_progress": 67,
      "sections": {
        "topLid": {
          "items": 3,
          "weight": 800,
          "name": "Top Lid",
          "color": "#3b82f6"
        }
      },
      "categories": {
        "first_aid": {
          "items": 1,
          "weight": 200
        }
      }
    }
  }
}
```

#### `POST /api/v1/backpacks`
Create new backpack configuration.

**Request Body:**
```json
{
  "name": "My Custom Pack",
  "type": "custom",
  "template_id": null,
  "is_template": false,
  "is_public": false,
  "items": [
    {
      "gear_id": 5,
      "custom_item_name": null,
      "category": "first_aid",
      "weight": 200,
      "quantity": 1,
      "notes": "Basic first aid kit"
    }
  ]
}
```

#### `PUT /api/v1/backpacks/{id}`
Update backpack configuration.

#### `DELETE /api/v1/backpacks/{id}`
Delete backpack configuration (only if not in use by trips).

#### `POST /api/v1/backpacks/{id}/duplicate`
Duplicate existing backpack.

**Request Body:**
```json
{
  "name": "Copy of Weekend Pack",
  "is_template": false,
  "is_public": false
}
```

### Templates

#### `GET /api/v1/backpacks/templates`
Get available backpack templates.

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Day Hike Essentials",
      "description": "Essential gear for single-day hiking adventures",
      "type": "day-hike",
      "difficulty": "beginner",
      "target_weight": 2000,
      "is_system_template": true,
      "estimated_stats": {
        "estimated_weight": 1800,
        "item_count": 6
      }
    }
  ]
}
```

#### `POST /api/v1/backpacks/from-template/{templateId}`
Create backpack from template.

**Request Body:**
```json
{
  "name": "My Day Hike Pack"
}
```

### Smart Features

#### `GET /api/v1/backpacks/{id}/suggestions`
Get packing suggestions for backpack.

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "type": "missing_category",
      "category": "shelter",
      "message": "Consider adding shelter items",
      "gear_options": [
        {
          "id": 10,
          "name": "Ultralight Tent",
          "category": "shelter",
          "weight": 800
        }
      ]
    }
  ]
}
```

### Trip Integration

#### `PUT /api/v1/trips/{id}/backpack`
Update trip's backpack assignment.

**Request Body:**
```json
{
  "backpack_id": 1
}
```

#### Updated Trip Endpoints
All trip endpoints now include backpack information:

```json
{
  "id": 1,
  "name": "Weekend in the Mountains",
  "backpack_id": 1,
  "backpack": {
    "id": 1,
    "name": "Weekend Warriors Pack",
    "type": "weekend",
    "total_weight": 8500,
    "total_items": 12
  }
}
```

## Section Assignment Logic

The system uses intelligent section assignment based on gear categories:

- **Top Lid** (`topLid`): Frequently accessed items
  - food, first_aid, electronics
  - Color: Blue (#3b82f6)

- **Front Pocket** (`frontPocket`): Navigation and safety
  - navigation, safety, tools
  - Color: Orange (#f59e0b)

- **Side Pockets** (`sidePockets`): Water and cooking
  - water, cooking
  - Color: Purple (#8b5cf6)

- **Main Body** (`mainBody`): General gear
  - clothing, hygiene, footwear, backpack
  - Color: Green (#10b981)

- **Bottom** (`bottom`): Heavy items
  - shelter, sleep_system
  - Color: Red (#ef4444)

## Weight Calculations

- **Total Weight**: Sum of all items (weight × quantity)
- **Base Weight**: Excludes consumables (food, water) and worn items
- **Packed Weight**: Only items marked as packed
- **Section Capacity**: Percentage based on actual weight distribution

## Security & Validation

- All endpoints require authentication
- Input validation using fluent validator
- User can only access their own backpacks
- Backpack ownership verified for trip assignments
- SQL injection prevention with prepared statements
- XSS protection with input sanitization

## Error Handling

Standard HTTP status codes:
- `200`: Success
- `201`: Created
- `400`: Bad Request (validation errors)
- `401`: Unauthorized
- `403`: Forbidden
- `404`: Not Found
- `409`: Conflict (backpack in use)
- `500`: Server Error

Error response format:
```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Validation failed",
    "errors": {
      "name": ["Name is required"],
      "type": ["Invalid backpack type"]
    }
  }
}
```

## Usage Examples

### Creating a Day Hike Pack from Template

1. Get available templates:
   ```
   GET /api/v1/backpacks/templates
   ```

2. Create from template:
   ```
   POST /api/v1/backpacks/from-template/1
   {
     "name": "My Day Hike Pack"
   }
   ```

3. Customize items:
   ```
   PUT /api/v1/backpacks/5
   {
     "items": [...]
   }
   ```

4. Assign to trip:
   ```
   PUT /api/v1/trips/10/backpack
   {
     "backpack_id": 5
   }
   ```

### Building a Custom Ultralight Pack

1. Create empty backpack:
   ```
   POST /api/v1/backpacks
   {
     "name": "Ultralight Setup",
     "type": "ultralight"
   }
   ```

2. Get suggestions:
   ```
   GET /api/v1/backpacks/6/suggestions
   ```

3. Add items based on suggestions and personal gear
4. Fine-tune section assignments and weights

## Migration Notes

- Existing trips table updated with `backpack_id` column
- Default "My First Backpack" created for existing users
- Starter items added to give users a foundation
- Original packing list data preserved for safety
- System templates pre-populated

## Performance Considerations

- Indexes on user_id, type, and commonly queried fields
- Eager loading of sections and items when requested
- Caching of template data
- Optimized queries for statistics calculations
- Lazy loading of detailed item information

This API provides a complete backpack-centric workflow that enhances the user experience while maintaining backward compatibility with existing trip data.