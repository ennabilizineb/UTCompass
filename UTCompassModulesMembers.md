# UTCompass Transportation App

> Campus transportation, wayfinding and parking management system for the UTM Johor Bahru community.
> SCSE2243 Application Development Project 1 · Section 01 · Semester 1 2026/2027

**Tech stack:** HTML5 · CSS3 · Bootstrap 5 · JavaScript (AJAX / Fetch API) · PHP 8.5 (Apache / XAMPP) · MySQL · PHPMailer · Postman · GitHub · Trello

---

## TINKER CO. MEMBERS

| Github Nickname | Name | Matric Number | Subsystem |
|-----------------|------|---------------|-----------|
| @zeng1608 | Zeng Liting | A24CS4073 | 1 – Shuttle Schedule & Route Management |
| @ennabilizineb | Ennabili Zineb | A24CS4057 | 2 – Real-Time GPS & Fleet Tracking |
| @Rawan740 | Rawan MohamedSalih Magzob | A24CS4066 | 3 – Ride Reservation & Alert Notification |
| @asmtahsin | Abu Saleh Md Tahsin | A24CS4060 | 4 – Parking Availability & Reservation |

## SPRINT PLAN

| Sprint | Focus |
|--------|-------|
| 1 | Module 1 of each subsystem, sprint report |
| 2 | Module 2 of each subsystem, sprint report |
| 3 | Module 3 of each subsystem, sprint report |
| 4 | Cross-subsystem integration, SIT, UAT, bug fixing, final report |

---

## SUBSYSTEM 1 : ZENG LITING

| Sprint | Module | FrontEnd | BackEnd | Database |
|--------|--------|----------|---------|----------|
| 1 | Route-level Detail Management | <ul><li>[Route Management Page](assets/index/admin.php)</li><li>[Bus Stop List Page](assets/index/routes.php)</li><li>[Route Details Page](assets/index/routes.php)</li></ul> | <ul><li>[Route JSON API](api/routes/routes.php)</li><li>[Bus Stop Management API](api/routes/stops.php)</li></ul> | <ul><li>[Routes Table](database/schema.sql)</li><li>[Bus Stops Table](database/schema.sql)</li><li>[Route Stops Table](database/schema.sql)</li></ul> |
| 2 | Vehicle and Driver Route Assignment | <ul><li>[Vehicle Management Page](assets/index/vehicles.php)</li><li>[Driver Management Page](assets/index/drivers.php)</li><li>[Route Assignment Page](assets/index/assignments.php)</li></ul> | <ul><li>[Vehicle API](api/routes/vehicles.php)</li><li>[Driver API](api/routes/drivers.php)</li><li>[Assignment API](api/routes/assignments.php)</li></ul> | <ul><li>[Vehicles Table](database/01_vehicles.sql)</li><li>[Drivers Table](database/02_drivers.sql)</li><li>[Route Assignments Table](database/03_assignments.sql)</li></ul> |
| 3 | Shuttle Bus Timetable Management | <ul><li>[Shuttle Timetable Page](frontend/shuttle_timetable.html)</li><li>[Timetable Management Page](frontend/timetable_management.html)</li><li>[Schedule Search & Filter](frontend/schedule_filter.js)</li></ul> | <ul><li>[Timetable CRUD API](backend/api/timetables.php)</li><li>[Schedule Retrieval API](backend/api/schedules.php)</li><li>[Timetable Conflict Validation](backend/helpers/timetable_validation.php)</li></ul> | <ul><li>[Timetables Table](database/timetables.sql)</li><li>[Routes Table](database/routes.sql)</li><li>[Route Stops Table](database/route_stops.sql)</li></ul> |
| 4 | Integration | <ul><li>[Integrated Route & Schedule View](frontend/route_schedule.html)</li><li>[UI Testing & Refinement](frontend/)</li></ul> | <ul><li>[API Integration](backend/api/)</li><li>[Integration Testing & Bug Fixing](tests/)</li></ul> | <ul><li>[Database Integration](database/)</li><li>[Data Consistency Validation](tests/)</li></ul> |

---

## SUBSYSTEM 2 : ENNABILI ZINEB

| Sprint | Module | FrontEnd | BackEnd | Database |
|--------|--------|----------|---------|----------|
| 1 | Telemetry Ingestion & Data Smoothing | <ul><li>[GPS Simulator Page](assets/index/gps_simulator.html)</li><li>[Telemetry Monitor Page (Admin)](assets/index/telemetry_monitor.html)</li></ul> | <ul><li>[Telemetry Controller](api/tracking/telemetry.php)</li><li>[Data Smoothing Helper](includes/smoothing.php)</li></ul> | <ul><li>[GPS Records Table](database/gps_records.sql)</li><li>[Vehicles Table](database/vehicles.sql)</li></ul> |
| 2 | Live Streaming & Client Broadcast | <ul><li>[Live Map Page](assets/index/live_map.html)</li><li>[Live Stream Script](assets/script/live_stream.js)</li><li>[GPS Simulator Page](assets/index/gps_simulator.html)</li><li>[GPS Simulator Script](assets/script/gps_simulator.js)</li><li>[Telemetry Monitor Page](assets/index/telemetry_monitor.html)</li></ul> | <ul><li>[SSE Live Stream Controller](api/tracking/stream.php)</li><li>[Telemetry Ingestion Controller](api/tracking/telemetry.php)</li><li>[Database Connection](includes/db.php)</li></ul> | <ul><li>[Vehicles Table](database/vehicles.sql)</li>|| 3 | Dynamic ETA & Route Progress Engine | <ul><li>[ETA Board Page](frontend/eta_board.html)</li><li>[Route Progress Page](frontend/route_progress.html)</li></ul> | <ul><li>[ETA Controller](backend/api/eta.php)</li><li>[Route Progress Engine](backend/helpers/route_progress.php)</li></ul> | <ul><li>[Stops Table](database/stops.sql)</li><li>[Routes Table](database/routes.sql)</li><li>[Timetables Table](database/timetables.sql)</li></ul> |
| 4 | Integration | <ul><li>[Integrated Dashboard Page](frontend/dashboard.html)</li><li>[Live Map and ETA Linking](frontend/live_map.html)</li></ul> | <ul><li>[API Integration Layer](backend/api/index.php)</li><li>[Postman Test Collection](tests/postman_collection.json)</li></ul> | <ul><li>[Unified Database Schema](database/utcompass.sql)</li></ul> |

---

## SUBSYSTEM 3 : RAWAN MOHAMEDSALIH MAGZOB

| Sprint | Module | FrontEnd | BackEnd | Database |
|--------|--------|----------|---------|----------|
| 1 | Passenger Check-in & Pass Verification | <ul><li>[Passenger Check-in Page](reservations/checkin.php)</li><li>[Check-in History Page (Admin)](reservations/history.php)</li><li>[Page Styles](assets/style/utcompass-s3.css)</li><li>[Page Script](assets/script/checkin.js)</li></ul> | <ul><li>[Check-in API](api/reservations/checkin.php)</li><li>[Pass Verification API](api/reservations/verify_pass.php)</li><li>[Check-in History API](api/reservations/checkin_history.php)</li><li>[Pass Verification Helper](includes/pass_verification.php)</li></ul> | <ul><li>[Sprint 1 Schema](database/s3_schema.sql)</li><li>[Demo Data](database/s3_seed.sql)</li></ul> |
| 2 | Service Disruption & Delay Alerts | <ul><li>[Service Alerts Page](frontend/alerts.html)</li><li>[Manage Alerts Page (Admin)](frontend/admin_disruptions.html)</li></ul> | <ul><li>[Disruptions Controller](backend/api/disruptions.php)</li><li>[Disruption Rules Helper](backend/helpers/disruption_rules.php)</li></ul> | <ul><li>[Disruptions Table](database/disruptions.sql)</li><li>[Check-in Shuttles Table](database/checkin_shuttles.sql)</li></ul> |
| 3 | Passenger Demand & Usage Analytics | <ul><li>[Usage Dashboard Page (Admin)](frontend/usage_dashboard.html)</li></ul> | <ul><li>[Usage Analytics Controller](backend/api/usage_analytics.php)</li><li>[Usage Analytics Helper](backend/helpers/usage_analytics.php)</li></ul> | <ul><li>[Check-ins Table](database/checkins.sql)</li><li>[Usage Demo Data](database/usage_seed.sql)</li></ul> |
| 4 | Integration | <ul><li>[Passenger Dashboard Page](frontend/passenger_dashboard.html)</li><li>[Shared Front-end Helpers](frontend/js/common.js)</li></ul> | <ul><li>[Passenger Summary Controller](backend/api/passenger_summary.php)</li><li>[Admin Guard Helper](backend/helpers/auth_guard.php)</li><li>[Postman Test Collection](tests/subsystem3_postman_collection.json)</li></ul> | <ul><li>[Subsystem 3 Integration Views](database/subsystem3_integration.sql)</li></ul> |

---

## SUBSYSTEM 4 : ABU SALEH MD TAHSIN


| **Sprint** | **Module** | **FrontEnd** | **BackEnd** | **Database** |
| ---------- | ---------- | ------------ | ----------- | ------------ |
| 1 | Parking Lot Monitoring | <ul><li>[Parking Dashboard](assets/index/dashboard.php)</li><li>[Shared CSS](assets/style/style.css)</li><li>[UTCompass Theme](assets/style/utcompass-theme.css)</li><li>[Parking JavaScript](assets/script/parking.js)</li><li>[UTCompass Logo](assets/img/utcompass-logo.webp)</li></ul> | <ul><li>[Parking Data Controller](api/parking/get_parking_data.php)</li><li>[Parking Status Controller](api/parking/update_status.php)</li></ul> | <ul><li>[Parking Database](database/parking_database.sql)</li></ul> |
| 2 | Space Allocation | <ul><li>[Parking Reservation Page](assets/index/reservation.php)</li><li>[Space Selection Page](assets/index/reservation.php)</li></ul> | <ul><li>[Reservation Controller](api/parking/allocation.php)</li><li>[Space Allocation Controller](api/parking/allocation.php)</li></ul> | <ul><li>[Parking Reservations Table](database/parking_reservations.sql)</li><li>[Parking Spaces Table](database/parking_database.sql)</li></ul> |
| 3 | Customer Support | <ul><li>[Parking Support Page](assets/index/customer_support.php)</li><li>[Report Issue Page](assets/index/customer_support.php)</li></ul> | <ul><li>[Support Ticket Controller](assets/index/customer_support.php)</li><li>[Ticket Management Controller](assets/index/customer_support.php)</li></ul> | <ul><li>[Support Tickets Table](database/support_tickets.sql)</li></ul> |
| 4 | Integration | <ul><li>[Parking Overview Page](frontend/parking_overview.html)</li><li>[Integrated Parking Page](frontend/integrated_parking.html)</li></ul> | <ul><li>[Parking API](backend/api/parking_api.php)</li><li>[Parking Integration](backend/api/parking_integration.php)</li></ul> | <ul><li>[Parking System Database](database/parking_system.sql)</li></ul> |

