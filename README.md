# Statamic Developer Portfolio

This project demonstrates how to build a developer portfolio on Statamic, leveraging its flat-file CMS capabilities while integrating dynamic features through Laravel.

## Goal

Instead of building a typical blog, build a dynamic portfolio where your work is managed via Statamic’s flat-file CMS, while dynamic features (like project interest forms or GitHub stats) use native Laravel routes and controllers.

### **Why This is Great Practice**

- **Statamic Flat-File Basics:** You’ll create collections (Projects, Articles) and global sets (Site Settings, Social Links) without needing a database for basic content.
- **Antlers vs. Blade:** Practice using Statamic's **Antlers** templating engine alongside or inside **Blade** views.
- **Laravel Integration:** Combine Statamic’s entry fetching with custom Laravel routes, Alpine.js/Vue, or Livewire for dynamic interactions.

## Requirements

### **Project Showcase Collection (Statamic)**

Set up a `projects` collection with fields for:

- Project Name & Tagline
- Featured Image
- Tech Stack (Taxonomy: Laravel, Vue, Tailwind, etc.)
- Markdown / Bard content field for deep dives.

### **Dynamic "Request a Demo" or "Contact" Form (Laravel)**

- Let visitors submit an inquiry for a project using Statamic's built-in **Forms** feature or a native Laravel controller with form validation.

### **Taxonomy Filtering (Antlers / Blade)**

- Create a filterable grid where clicking a tech stack (e.g., `#Laravel`) lists all matching projects using Statamic’s built-in taxonomy tag (`{{ taxonomy:tech_stack }}`).

### **Custom API Route (Laravel)**

- Add a custom Laravel API route (`/api/projects/stats`) that reads your Statamic collection entries via `Statamic\Entries\Entry::whereCollection('projects')` and returns total counts or featured tech breakdown as JSON.

## How Are These Requirements Met?

### **Project Showcase Collection (Statamic)**

1. Create a 'projects' collection in Statamic. Each item in a collection uses a blueprint.
2. In the control panel, click the three dots next to "Save & Publish" and select "Edit Blueprint" to add fields for Project Name, Tagline, Featured Image, Tech Stack (as a taxonomy), and a Markdown/Bard field for detailed content where necessary.
    - For "Tech Stack", you need to create a taxonomy. If you want to be able to create a new taxonomy term on the fly, make sure to check the "Allow Creating New Terms" option in the taxonomy settings.

### **Dynamic "Request a Demo" or "Contact" Form (Laravel)**

1. In the pages collection, add a "Contact" page.
2. Navigate to Tools > Forms (if using Pro) and click "Create Form". Name it whatever you like (e.g., "Inquiry"). If not using pro, you have to hard code more features. See the [Statamic Forms Documentation](https://statamic.dev/forms) for more information.
3. A form also has a blueprint. Click on the three dots on your form and click "Edit Blueprint" to add fields for Name, Email, and Message. You can also add a dropdown for the project they are interested in.

### **Taxonomy Filtering (Antlers / Blade)**

1. For this, you can use any JS framework, but I use Alpine.js, because it pairs well with Laravel. Install it via npm and then update resources/js/app.js to include Alpine.
2. In the Antlers template where you store the projects, you can use the `{{ taxonomy:tech_stack }}` tag to loop through the tech stack terms and create filter buttons. When a button is clicked, you can use Alpine.js to filter the displayed projects based on the selected tech stack.

### **Custom API Route (Laravel)**

1. In your Laravel API routes file (routes/api.php), create a new route for your API endpoint. For example:
   ```php
   Route::get('/api/projects/stats', [ProjectStatsController::class, 'index']);
   ```
2. Create a new controller (e.g., `ProjectStatsController`) and implement the `index` method to fetch the project entries from the Statamic collection and return the desired statistics as JSON. You can use `Statamic\Entries\Entry::whereCollection('projects')` to retrieve the entries.