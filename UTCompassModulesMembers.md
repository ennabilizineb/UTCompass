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
| 1 | Route-level Detail Management | <ul><li>[Route Management Page](frontend/route_management.html)</li><li>[Bus Stop List Page](frontend/bus_stops.html)</li><li>[Route Details Page](frontend/route_details.html)</li></ul> | <ul><li>[Route CRUD API](backend/api/routes.php)</li><li>[Bus Stop Management API](backend/api/bus_stops.php)</li></ul> | <ul><li>[Routes Table](database/routes.sql)</li><li>[Bus Stops Table](database/bus_stops.sql)</li><li>[Route Stops Table](database/route_stops.sql)</li></ul> |
| 2 | Vehicle and Driver Route Assignment | <ul><li>[Vehicle Assignment Page](frontend/vehicle_assignment.html)</li><li>[Driver Assignment Page](frontend/driver_assignment.html)</li><li>[Assignment Overview Page](frontend/assignment_overview.html)</li></ul> | <ul><li>[Vehicle Assignment API](backend/api/vehicle_assignment.php)</li><li>[Driver Assignment API](backend/api/driver_assignment.php)</li><li>[Assignment Validation](backend/helpers/assignment_validation.php)</li></ul> | <ul><li>[Vehicles Table](database/vehicles.sql)</li><li>[Drivers Table](database/drivers.sql)</li><li>[Route Assignments Table](database/route_assignments.sql)</li></ul> |
| 3 | Shuttle Bus Timetable Management | <ul><li>[Shuttle Timetable Page](frontend/shuttle_timetable.html)</li><li>[Timetable Management Page](frontend/timetable_management.html)</li><li>[Schedule Search & Filter](frontend/schedule_filter.js)</li></ul> | <ul><li>[Timetable CRUD API](backend/api/timetables.php)</li><li>[Schedule Retrieval API](backend/api/schedules.php)</li><li>[Timetable Conflict Validation](backend/helpers/timetable_validation.php)</li></ul> | <ul><li>[Timetables Table](database/timetables.sql)</li><li>[Routes Table](database/routes.sql)</li><li>[Route Stops Table](database/route_stops.sql)</li></ul> |
| 4 | Integration | <ul><li>[Integrated Route & Schedule View](frontend/route_schedule.html)</li><li>[UI Testing & Refinement](frontend/)</li></ul> | <ul><li>[API Integration](backend/api/)</li><li>[Integration Testing & Bug Fixing](tests/)</li></ul> | <ul><li>[Database Integration](database/)</li><li>[Data Consistency Validation](tests/)</li></ul> |

---

## SUBSYSTEM 2 : ENNABILI ZINEB

| Sprint | Module | FrontEnd | BackEnd | Database |
|--------|--------|----------|---------|----------|
| 1 | Telemetry Ingestion & Data Smoothing | <ul><li>[GPS Simulator Page](assets/index/gps_simulator.html)</li><li>[Telemetry Monitor Page (Admin)](assets/index/telemetry_monitor.html)</li></ul> | <ul><li>[Telemetry Controller](api/tracking/telemetry.php)</li><li>[Data Smoothing Helper](includes/smoothing.php)</li></ul> | <ul><li>[GPS Records Table](database/gps_records.sql)</li><li>[Vehicles Table](database/vehicles.sql)</li></ul> |
| 2 | Live Streaming & Client Broadcast | <ul><li>[Live Map Page](frontend/live_map.html)</li><li>[Bus Detail Panel](frontend/bus_detail.html)</li><li>[Route Overlay Component](frontend/js/route_overlay.js)</li></ul> | <ul><li>[Live Location Controller](backend/api/live_location.php)</li><li>[Broadcast Controller](backend/api/broadcast.php)</li></ul> | <ul><li>[GPS Records Table](database/gps_records.sql)</li><li>[Vehicles Table](database/vehicles.sql)</li></ul> |
| 3 | Dynamic ETA & Route Progress Engine | <ul><li>[ETA Board Page](frontend/eta_board.html)</li><li>[Route Progress Page](frontend/route_progress.html)</li></ul> | <ul><li>[ETA Controller](backend/api/eta.php)</li><li>[Route Progress Engine](backend/helpers/route_progress.php)</li></ul> | <ul><li>[Stops Table](database/stops.sql)</li><li>[Routes Table](database/routes.sql)</li><li>[Timetables Table](database/timetables.sql)</li></ul> |
| 4 | Integration | <ul><li>[Integrated Dashboard Page](frontend/dashboard.html)</li><li>[Live Map and ETA Linking](frontend/live_map.html)</li></ul> | <ul><li>[API Integration Layer](backend/api/index.php)</li><li>[Postman Test Collection](tests/postman_collection.json)</li></ul> | <ul><li>[Unified Database Schema](database/utcompass.sql)</li></ul> |

---

## SUBSYSTEM 3 : RAWAN MOHAMEDSALIH MAGZOB

| Sprint | Module | FrontEnd | BackEnd | Database |
|--------|--------|----------|---------|----------|
| 1 | Passenger Check-in & Pass Verification | <ul><li>[Passenger Check-in Page](frontend/passenger_checkin.html)</li><li>[Check-in History Page (Admin)](frontend/checkin_history.html)</li></ul> | <ul><li>[Check-in Controller](backend/api/checkin.php)</li><li>[Pass Verification Controller](backend/api/verify_pass.php)</li><li>[Pass Verification Helper](backend/helpers/pass_verification.php)</li></ul> | <ul><li>[Passengers Table](database/passengers.sql)</li><li>[Passes Table](database/passes.sql)</li><li>[Check-ins Table](database/checkins.sql)</li></ul> |
| 2 | Service Disruption & Delay Alerts | <ul><li>[Service Alerts Page](frontend/alerts.html)</li><li>[Manage Alerts Page (Admin)](frontend/admin_disruptions.html)</li></ul> | <ul><li>[Disruptions Controller](backend/api/disruptions.php)</li><li>[Disruption Rules Helper](backend/helpers/disruption_rules.php)</li></ul> | <ul><li>[Disruptions Table](database/disruptions.sql)</li><li>[Check-in Shuttles Table](database/checkin_shuttles.sql)</li></ul> |
| 3 | Passenger Demand & Usage Analytics | <ul><li>[Usage Dashboard Page (Admin)](frontend/usage_dashboard.html)</li></ul> | <ul><li>[Usage Analytics Controller](backend/api/usage_analytics.php)</li><li>[Usage Analytics Helper](backend/helpers/usage_analytics.php)</li></ul> | <ul><li>[Check-ins Table](database/checkins.sql)</li><li>[Usage Demo Data](database/usage_seed.sql)</li></ul> |
| 4 | Integration | <ul><li>[Passenger Dashboard Page](frontend/passenger_dashboard.html)</li><li>[Shared Front-end Helpers](frontend/js/common.js)</li></ul> | <ul><li>[Passenger Summary Controller](backend/api/passenger_summary.php)</li><li>[Admin Guard Helper](backend/helpers/auth_guard.php)</li><li>[Postman Test Collection](tests/subsystem3_postman_collection.json)</li></ul> | <ul><li>[Subsystem 3 Integration Views](database/subsystem3_integration.sql)</li></ul> |

---

## SUBSYSTEM 4 : ABU SALEH MD TAHSIN


| Sprint | Module | FrontEnd | BackEnd | Database |
|---|---|---|---|---|
| 1 | Parking Lot Monitoring | • [Parking Dashboard](https://github.com/ennabilizineb/UTCompass/blob/main/frontend/parking_dashboard.html) <br> • [Parking Map](https://github.com/ennabilizineb/UTCompass/blob/main/frontend/parking_map.html) | • [Parking Status Controller](https://github.com/ennabilizineb/UTCompass/blob/main/backend/api/parking_status.php) <br> • [Occupancy Controller](https://github.com/ennabilizineb/UTCompass/blob/main/backend/api/occupancy.php) | • [Parking Lots Table](https://github.com/ennabilizineb/UTCompass/blob/main/database/parking_lots.sql) <br> • [Parking Spaces Table](https://github.com/ennabilizineb/UTCompass/blob/main/database/parking_spaces.sql) |
| 2 | Space Allocation | • [Parking Reservation Page](https://github.com/ennabilizineb/UTCompass/blob/main/frontend/parking_reservation.html) <br> • [Space Selection Page](https://github.com/ennabilizineb/UTCompass/blob/main/frontend/space_selection.html) | • [Reservation Controller](https://github.com/ennabilizineb/UTCompass/blob/main/backend/api/reservation.php) <br> • [Space Allocation Controller](https://github.com/ennabilizineb/UTCompass/blob/main/backend/api/space_allocation.php) | • [Parking Reservations Table](https://github.com/ennabilizineb/UTCompass/blob/main/database/parking_reservations.sql) <br> • [Parking Spaces Table](https://github.com/ennabilizineb/UTCompass/blob/main/database/parking_spaces.sql) |
| 3 | Customer Support | • [Parking Support Page](https://github.com/ennabilizineb/UTCompass/blob/main/frontend/parking_support.html) <br> • [Report Issue Page](https://github.com/ennabilizineb/UTCompass/blob/main/frontend/report_issue.html) | • [Support Ticket Controller](https://github.com/ennabilizineb/UTCompass/blob/main/backend/api/support_ticket.php) <br> • [Ticket Management Controller](https://github.com/ennabilizineb/UTCompass/blob/main/backend/api/ticket_management.php) | • [Support Tickets Table](https://github.com/ennabilizineb/UTCompass/blob/main/database/support_tickets.sql) |
| 4 | Integration | • [Parking Overview Page](https://github.com/ennabilizineb/UTCompass/blob/main/frontend/parking_overview.html) <br> • [Integrated Parking Page](https://github.com/ennabilizineb/UTCompass/blob/main/frontend/integrated_parking.html) | • [Parking API](https://github.com/ennabilizineb/UTCompass/blob/main/backend/api/parking_api.php) <br> • [Parking Integration](https://github.com/ennabilizineb/UTCompass/blob/main/backend/api/parking_integration.php) | • [Parking System Database](https://github.com/ennabilizineb/UTCompass/blob/main/database/parking_system.sql) |
