ResearchConnect: A Collaborative Platform for Innovation
ResearchConnect is a full-stack web application designed to bridge the gap between academic research and real-world impact. It provides a dynamic ecosystem where researchers can showcase their projects, collaborators can lend their expertise, and investors can discover and fund the next wave of innovation.

🚀 About The Project
In the world of research, many brilliant ideas struggle to gain visibility and secure the necessary funding or collaborative support to thrive. ResearchConnect tackles this challenge by creating a centralized, user-friendly platform that connects the key players in the innovation lifecycle. Whether you're a professor seeking funding for groundbreaking work, a student looking to join a project, or an investor searching for impactful ventures, this platform provides the tools to connect and collaborate effectively.

Key Features
Role-Based User System: Separate registration, login, and dashboard experiences for three distinct user types:

Researchers: Post projects, manage funding goals, and review collaboration requests.

Collaborators: Discover projects and apply to join research teams.

Investors: Browse investment opportunities and track project progress.

Advanced Project Discovery: A powerful, filterable interface to search for projects by keyword, category, funding status, and institution.

Formal Collaboration Workflow: A structured system for collaborators to send formal requests and for researchers to approve or deny them.

Comprehensive Review System: Users can leave ratings and comments on completed projects and for the researchers and collaborators they've worked with.

Internal Messaging System: A full-featured private messaging system with Inbox, Sent, and Trash folders, unread indicators, and search functionality.

Dynamic User Profiles: Publicly viewable user profiles showcasing expertise, institution, and contributions.

🛠️ Technology Stack
This project is built with a combination of robust and widely-used technologies to ensure a scalable and maintainable application.

| Frontend                               | Backend                                     | Database                        |
| -------------------------------------- | ------------------------------------------- | ------------------------------- |
| ![HTML5](https://img.shields.io/badge/html5-%23E34F26.svg?style=for-the-badge&logo=html5&logoColor=white) | ![PHP](https://img.shields.io/badge/php-%23777BB4.svg?style=for-the-badge&logo=php&logoColor=white) | ![MySQL](https://img.shields.io/badge/mysql-%2300f.svg?style=for-the-badge&logo=mysql&logoColor=white) |
| ![CSS3](https://img.shields.io/badge/css3-%231572B6.svg?style=for-the-badge&logo=css3&logoColor=white) | | |
| ![JavaScript](https://img.shields.io/badge/javascript-%23323330.svg?style=for-the-badge&logo=javascript&logoColor=%23F7DF1E) | | |

⚙️ Getting Started
To get a local copy up and running, follow these simple steps.

Prerequisites
You will need the following software installed on your machine:

XAMPP (or any other Apache/MySQL/PHP server stack) with PHP 8.2 or newer

Download XAMPP

Installation
Clone the Repository

git clone https://github.com/Fallin4uu/Research-Connect.git

Frontend Setup

Move the entire project folder into your XAMPP's htdocs directory. (e.g., C:\xampp\htdocs\research-connect)

Database Setup

Start the Apache and MySQL services from the XAMPP Control Panel.

Open your web browser and navigate to http://localhost/phpmyadmin.

Go to the "Import" tab and import research_connect.sql. It creates the research_connect database, its tables and the demo accounts.

(Already have an older research_connect database? Import upgrade.sql instead.)

Access the Application

You can now access the web application by navigating to http://localhost/research-connect/home.html in your web browser.

Demo accounts (the password of each one is password123):

- alim@demo.com (researcher)
- collaborator@demo.com (collaborator)
- investor@demo.com (investor)

They are for local use. Delete them before putting the site online.

Pledges only record an amount. The website does not take payments. Messages from the contact form are in the contact_messages table.

To use another database server, set the environment variables DB_HOST, DB_USER, DB_PASSWORD and DB_NAME.

🤝 Contributing
Contributions are what make the open-source community such an amazing place to learn, inspire, and create. Any contributions you make are greatly appreciated.

If you have a suggestion that would make this better, please fork the repo and create a pull request. You can also simply open an issue with the tag "enhancement".

Fork the Project

Create your Feature Branch (git checkout -b feature/AmazingFeature)

Commit your Changes (git commit -m 'Add some AmazingFeature')

Push to the Branch (git push origin feature/AmazingFeature)

Open a Pull Request

📄 License
Distributed under the MIT License. See LICENSE for more information.