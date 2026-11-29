app_spec.md.

This is a blog about my independant research project. I am studying the conflict over policy approaches to reduce unemployment during the automation scare of the 1960s because I want to find out why the government adopted certain policies to combat unemployment like job retraining and not other, more ambitious policies like the government as the employer of last resort and universal basic income in order to help my audience understand how the government can approach AI regulation in a way that protects people’s livelihoods to deal with the 20% unemployment prediction we are currently facing. 

I want to use this site to post my thoughts from differnt readings and to show my teacher the work I am doing. the site is for the domain. irh.lillyrosenthal.org 
IRH stands for Independant Research in History. 

General notes: 
I want the site to be one long page that the user can scroll through and I want each blog post to be it's own page. So that main page is the homepage (hero image) and the rest of the main page is links to blog articles. The site should be mainly in black and white and light blue and should feel historicy. I want to scroll past the homepage and see links to pages for each blog post I make. I want the site to playy around with differnt fonts like the New York Times does (maybe even those fonts). 

It should be a wordpress blog. Will be hosted on lillydebate@vps47444.dreamhostps.com.  Should deploy with a gitwebhook, config.local.php should have the gitwebhook password.  Should trigger ~/deploy/irh.lillyrosenthal.org.sh which should check out repository to ~/deploy/irh.lillyrosenthal.org.  the deploy script should deploy the code, copy config.local.php from ~/deploy/irh.lillyrosenthal.org.secrets/config.local.php, and place a DEPLOYED file on the web server with a date and time stamp and most recent git revision.  Repository will be in github.com:FriendlyNeighborhoodHacker/irh.lillyrosenthal.org

Homepage: 
I want the homepage to have one hero image with white text over it that says "Policy Approaches to Reduce Unemployment During the Automation Scare of the 1960s" and on the next line, it should say, "by Lillian Rosenthal"
Underneath the hero image should be the text:

"I am studying the conflict over policy approaches to reduce unemployment during the automation scare of the 1960s because I want to find out why the government adopted certain policies to combat unemployment like job retraining and not other, more ambitious policies like the government as the employer of last resort and universal basic income in order to help my audience understand how the government can approach AI regulation in a way that protects people’s livelihoods to deal with the 20% unemployment prediction we are currently facing."

Blog Section: 
The blog section is when the user scrolls past the homepage, they should see a list of blogs (most recent at the top). The blog should be displayed as a card which links to the page the content of that blog is on. The card should look like this:
[Blog title]
[tags]
[first three lines of the blog content]
[read length] -- this 

Blog Post pages:
Each blog post page should start with the blog title in big and underneath should have the date published and should have a read length.

[Blog Title]
[Date Published]
[read length]
[tags]
[blog content]
[tags]

I want to be able to sign in and post blogs. there should be a sign in as lilly button at the very top that should require a password. This status should allow the user to post, edit, and remove blogs. The command to remove the blog should have an "are you sure?" dialouge before deletion.

Upon posting a blog, the user should be prompted to input the [Blog Title], [Date Published], [read length], [blog content], [tags][works cited]. There should be a post button in blue. Each work inputted to work cited should be added seperatly. When adding works cited to a post, the user should be able to search through previously added works as well. 

At the top of the homepage, should be a nav bar with the options. One of these should be "Sources"

	The sources page should be a compiltion of all of the cited sources used. It should be in alphebetical order and without duplicates if multiple sources are used accross blog posts.