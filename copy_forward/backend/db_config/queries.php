<?php

//CREATE UPDATE DELETE QUERIES STUFF

//Member
function create_member($mysqli, $pseudonym, $email_address, $password_hash, $orcid_id) {}
function update_member($mysqli, $member_id, $pseudonym, $email_address, $password_hash, $orcid_id) {}
function delete_member($mysqli, $member_id){}

//Publication
function create_publication($mysqli, $author_id, $title, $content){}
function update_publication($mysqli, $publication_id, $author_id, $title, $content){}
function delete_publication($mysqli, $publication_id,){}

//Charity 
function create_charity($mysqli,$name,$description){}
function update_charity($mysqli, $charity_id, $name, $description){}
function delete_charity($mysqli, $charity_id) {}


//Committee
function create_committee($mysqli, $name, $description){}
function update_committee($mysqli, $committee_id, $name, $description){}
function delete_committee($mysqli, $committee_id) {}


?>
