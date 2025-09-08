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
| ![CSS3](https://img.shields.io/badge/css3-%231572B6.svg?style=for-the-badge&logo=css3&logoColor=white) | ![NodeJS](https://img.shields.io/badge/node.js-6DA55F?style=for-the-badge&logo=node.js&logoColor=white) | |
| ![JavaScript](https://img.shields.io/badge/javascript-%23323330.svg?style=for-the-badge&logo=javascript&logoColor=%23F7DF1E) | ![Express.js](https://img.shields.io/badge/express.js-%23404d59.svg?style=for-the-badge&logo=express&logoColor=%2361DAFB) | |


















⚙️ Getting Started
To get a local copy up and running, follow these simple steps.

Prerequisites
You will need the following software installed on your machine:

XAMPP (or any other Apache/MySQL/PHP server stack)

Download XAMPP

Node.js (which includes npm)

Download Node.js

Installation
Clone the Repository

git clone [https://github.com/your-username/research-connect.git](https://github.com/your-username/research-connect.git)

Frontend Setup

Move the entire project folder into your XAMPP's htdocs directory. (e.g., C:\xampp\htdocs\research-connect)

Database Setup

Start the Apache and MySQL services from the XAMPP Control Panel.

Open your web browser and navigate to http://localhost/phpmyadmin.

Create a new database named research_connect.

Select the new database and go to the "Import" tab.

Import the database_setup.sql and database_updates.sql files to create all the necessary tables.

Backend API Server Setup

Open your terminal or command prompt.

Navigate to the project's root directory:

cd C:\xampp\htdocs\research-connect

Install the required NPM packages:

npm install

Start the Node.js API server:

node server.js

You should see the message: Node.js API server running on http://localhost:3000. Keep this terminal window open.

Access the Application

You can now access the web application by navigating to http://localhost/research-connect/home.html in your web browser.

🤝 Contributing
Contributions are what make the open-source community such an amazing place to learn, inspire, and create. Any contributions you make are greatly appreciated.

If you have a suggestion that would make this better, please fork the repo and create a pull request. You can also simply open an issue with the tag "enhancement".

Fork the Project

Create your Feature Branch (git checkout -b feature/AmazingFeature)

Commit your Changes (git commit -m 'Add some AmazingFeature')

Push to the Branch (git push origin feature/AmazingFeature)

Open a Pull Request

📄 License
Distributed under the MIT License. See LICENSE.txt for more information.