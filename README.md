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
