# PathSeeker – Career Passport Web Application

**Version:** 1.0  
**Category:** Full-Stack Application Development  
**Theme:** Career Passport  
**Developed by:** [MSG-TECHHUNTERS]  
**© Aptech Limited**

---

## Table of Contents

1. [Project Overview](#project-overview)  
2. [Purpose](#purpose)  
3. [Features](#features)  
4. [Technologies Used](#technologies-used)  
5. [System Requirements](#system-requirements)  
6. [Database Design](#database-design)  
7. [Installation Instructions](#installation-instructions)  
8. [User Credentials](#user-credentials)  
9. [Project Structure](#project-structure)  
10. [Video Demonstration](#video-demonstration)  
11. [Assumptions](#assumptions)  
12. [Acknowledgements](#acknowledgements)  

---

## Project Overview

PathSeeker is a **full-stack web application** designed to help students, graduates, and working professionals explore and choose career paths that best match their skills and interests.  
The application provides personalized recommendations through AI-powered quizzes, career banks, multimedia content, success stories, and dynamic dashboards.

---

## Purpose

The purpose of this project is to provide a **responsive and interactive Career Passport platform** that:  

- Offers tailored career guidance based on user type (Student, Graduate, Professional)  
- Provides interest-based quizzes and personalized recommendations  
- Streams multimedia content such as videos, podcasts, and tutorials  
- Allows downloading and bookmarking of career-related resources  
- Collects user feedback and displays analytics for administrators  

---

## Features

### User Authentication & Management
- Role-based registration and login (Student, Graduate, Professional, Admin)  
- Secure session management  
- Forgot password / Reset password via OTP or tokenized link  
- Editable user profile including education, skills, interests, and work experience  
- Optional resume upload  

### Personalized Dashboard
- Personalized greetings and activity summaries  
- Dynamic widgets like “Trending Careers” and “Top Picks for You”  
- Recommendations based on interaction history  

### Career Bank
- Multi-level filters (domain, skill match, salary, job demand)  
- Smart search with autocomplete and spell-check  
- Save search preferences  

### AI-Powered Interest Quiz
- Multi-step quiz with timers, sliders, and Likert scales  
- Progress tracking and quiz history  
- Career suggestions based on quiz results  

### Multimedia Center
- Stream videos, audio podcasts, and animations  
- Playback control, transcript toggle, and related content suggestions  
- Rating system for content  

### Success Stories Hub
- Timeline-style storytelling (path → challenges → outcomes)  
- Domain-based filtering  
- User-submitted stories (admin approval required)  

### Document Resource Library
- Downloadable PDFs, checklists, and infographics  
- Preview popups and backend-driven tagging  
- Admin can track downloads and popularity  

### Admin Control Panel
- Manage careers, multimedia content, quizzes, feedback, and success stories  
- Analytics for active users, popular content, and quiz attempts  

### Other Functionalities
- Bookmarking and note-taking  
- Dark mode and font-size adjustment for accessibility  
- Dynamic recommendations using session history and collaborative filtering  

---

## Technologies Used

### Frontend
- HTML5, CSS3, Bootstrap, JavaScript, jQuery  

### Backend
- PHP

### Database
- MySQL

### Tools
- XAMPP (for local hosting)  
- IDEs: Visual Studio

---

## System Requirements

### Hardware
- Intel Core i5/i7 Processor or higher  
- 8 GB RAM or higher  
- 500 GB Hard Disk  
- Color SVGA monitor, Mouse, Keyboard  

### Software
- Web Browser (Chrome, Firefox, Edge)  
- Database server (MySQL)  

---

## Database Design

Entities include:  
- Users (Students, Graduates, Professionals, Admin)  
- Careers / Job Roles  
- Quizzes / Questions / Results  
- Multimedia Content  
- Success Stories  
- Documents / Resources  
- Feedback / Ratings  

Relationships:  
- Users ↔ Careers (many-to-many via bookmarks)  
- Users ↔ Quizzes (one-to-many for attempts)  
- Multimedia / Documents ↔ Admin (CRUD operations)  


## Installation Instructions

1. Clone the repository:  
   ```bash
   git clone <repository-url>
   ```  
2. Set up the database using `pathseeker.sql` or provided schema files.  
3. Configure `.env` or `config.php` for database connection.  
4. Run the application on local server (XAMPP / WAMP / Laravel server).  
5. Access the application via `http://localhost/pathseeker`  

---

## User Credentials

| User Type     | Email                        | Password        |
|---------------|-------------------------     |---------------- |
| Admin         | Admin@PathSeeker.com         | SuperAdmin@123  |
| Professional  | Professional@pathseeker.com  | Professional@1  |
| Graduate      | Graduate@pathseeker.com      | Graduate@123    |
| Student       | Student@pathseeker.com       | Student@123     |

**End of README**

