# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Stack

Laravel 13 + PHP 8.4.1+ + Filament 5 + MySQL 8.4 + Tailwind CSS v4.

## Users

- **Owner:** System owner with full global access across all entities, including entity switching, users, roles, settings, reports, and audit logs. Replaces the legacy Super Admin role.
- **HR Admin (per entity):** Entity-scoped HR practitioner managing employees, attendance, leave, payroll, recruitment, performance, and training for their assigned entity. Can self-register with a company passkey when registration is enabled.
- **Employee:** Self-service portal access for personal profile, DTR, leave requests, payslips, performance, and company announcements.
- **Attendance Kiosk:** Backend-only front-desk role limited to the QR attendance scanner for recording employee time-in and time-out.

## Product Purpose

Unified multi-entity Human Resource Information System for the KM100 Philippine corporate group (KM100 Skills and Training Center, Inc., Knoah Mari, Red Goose, STC, and PETC), supporting entity transfers with history, Philippine statutory compliance, RA 10173 Data Privacy encryption/masking, and end-to-end HR operations.

## Operating Context

High-density operational HR and payroll administration with Philippine formats (`₱` currency, `Month DD, YYYY` dates, `Asia/Manila` timezone), strict entity-level query isolation, and audit logging on sensitive changes.

## Brand Commitments

- Brand logo: `public/images/km100-logo.jpg` (KM100 Skills and Training Center, Inc. circular charcoal `#3B3B3D` and industrial orange `#F2851D` seal).
- Palette: KM100 Charcoal/Graphite neutrals paired with accessible KM100 Industrial Orange accents.
