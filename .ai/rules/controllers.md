---
paths:
  - 'app/Http/Controllers/**'
  - app/Http/Controllers/CmdbRackController.php
---

# Controllers

## No DTOs or repository layer
Controllers build Eloquent queries inline and pass models, collections, and arrays around. There are no DTO or repository classes — do not introduce them. Extract to an Action or a Presenter when a controller method gets heavy.

## CMDB items installed on rack assets
Components and CMDB objects use parent_mount_id pointing to an asset mount in the same rack. Verify the component checkout asset or CMDB asset link matches that host. Only root asset/accessory mounts consume rack units. Move attached rows with their parent. Keep earlier component installations with no mounted host pending review, without inventing an asset position or height.
