# Shared application components

This directory is reserved for shared authentication, authorization, validation and reusable application functions. Portal entry points are in `/admin/` and `/staff/`; both rely on the central application and database configuration. Keep role checks server-side in PHP—folder URLs are not security controls by themselves.
