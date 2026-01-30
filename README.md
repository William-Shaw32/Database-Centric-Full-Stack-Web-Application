Home Page
<img width="1265" height="731" alt="image" src="https://github.com/user-attachments/assets/844303ff-5e70-4470-8971-5e7b7d08db43" />

User Profile
<img width="1399" height="1253" alt="image" src="https://github.com/user-attachments/assets/02e30ee4-ec1e-442e-8edf-c7f916d21e93" />

Statistics
<img width="1843" height="1461" alt="image" src="https://github.com/user-attachments/assets/b5f6eb76-54c9-4cce-91f6-56e64afa23a1" />

Admin Panel
<img width="2514" height="1275" alt="image" src="https://github.com/user-attachments/assets/e5ee13b5-1201-4f93-b477-27ea9736f86c" />

This repository implements a database-centric full-stack PHP web application that acts a publication management platform. The system is built on a normalized relational schema, using SQL as the primary mechanism for data modeling, integrity enforcement, and query-driven behavior.

The implementation emphasizes relational structure and schema-level design, allowing application behavior to be analyzed primarily through table relationships, constraints, and queries. The project serves as a focused exploration of SQL-driven application architecture in a full-stack context.

What this project demonstrates:
- Design of a scaled, interconnected relational database schema
- Use of SQL for data modeling, constraints, and referential integrity
- Implementation of server-side application logic in PHP
- End-to-end CRUD workflows backed by a relational database
- Integration of a relational backend with a PHP-based web frontend styled with CSS


- Program Specific Instructions
* There are two pure sql files in the program: schema.sql and Population.sql. Both of these will need to be run manually on the server if recreating the tables and table data
* The population script contains starter data such as members, publications, and downloads
* In order to sign in user any of the premade members you will need to use the premade 2FA matrix found in the Population script. All premade members start with the same matrix for convenience
* Once signed in you can create an invite code to create more members
* The rest of the internal logic of the copy forward program is fairly self-explainatory


- MATRIX FOR ALL STARTING MEMBERS

        1   2   3   4   5
    A   3   G   O   B   B
    B   E   B   3   A   2
    C   8   K   G   R   Z
    D   U   G   B   Y   K
    E   D   C   F   X   R

- PASSWORD FOR ALL STARTING MEMBERS: Password123!@#


- Directories

- index.php (Routes to the login page from the base url)
- CopyForwardWebsite
	- README.md
	- copy_forward
		-sql
			-schema.sql               (Schema)
			-Population.sql           (Starter Population Script)
		-backend
			-db_config
				-db.php	        (Database Connection)
			-helpers
				-query_functions.php (Generic query functions)
			-handlers (Backend Handlers with no Visuals)	
				handle_account_creation.php      
				handle_donation.php  handle_logout.php      
				handle_search_pub.php
				handle_admin.php                 
				handle_download.php  
				handle_message.php     
				handle_verify_inviter.php
				handle_comment.php               
				handle_edit_pub.php  
				handle_moderation.php  
				handle_warning.php
				handle_committee_membership.php  
				handle_invite.php    
				handle_profile.php
				handle_committee.php            
				handle_login.php    
				handle_pub_upload.php
		-frontend
			-php_pages (Front Facing Pages)
				admin_page.php           
				donate_page.php         
				matrix_verify_page.php       
				pub_upload_page.php
				appeal_page.php          
				edit_pub_page.php        
				messages_page.php            
				search_pub_page.php
				author_page.php          
				home_page.php            
				moderation_page.php          
				statistics_page.php
				committee_page.php       
				invitation_page.php      
				my_appeals_page.php          
				view_pub_page.php
				committees_page.php      
				invite_page.php          
				my_matrix_page.php           
				warnings_page.php
				create_account_page.php  
				login_page.php           
				my_profile_page.php
				debug_statistics.php     
				matrix_display_page.php  
				plagiarism_test_page.php
				discussion_page.php      
				matrix_renewal_page.php  
				pub_search_results_page.php
