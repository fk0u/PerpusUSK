# Contributing to Simple Library Web App

Makasih banget udah mau kontribusi ke project ini bang! 🙏

## 📋 Table of Contents

- [Code of Conduct](#code-of-conduct)
- [How Can I Contribute?](#how-can-i-contribute)
- [Development Setup](#development-setup)
- [Coding Standards](#coding-standards)
- [Commit Guidelines](#commit-guidelines)
- [Pull Request Process](#pull-request-process)

---

## 🤝 Code of Conduct

Project ini mengadopsi code of conduct yang simpel:

- **Be Respectful** - Hormati sesama kontributor
- **Be Professional** - Jaga komunikasi tetap profesional
- **Be Helpful** - Bantu sesama developer
- **No Harassment** - Gak ada toleransi buat harassment

---

## 💡 How Can I Contribute?

### 🐛 Reporting Bugs

Nemu bug? Report dengan cara:

1. **Check Existing Issues** - Pastikan bug belom dilaporin
2. **Create New Issue** dengan template:
   ```markdown
   **Describe the bug**
   A clear and concise description of what the bug is.

   **To Reproduce**
   Steps to reproduce the behavior:
   1. Go to '...'
   2. Click on '....'
   3. Scroll down to '....'
   4. See error

   **Expected behavior**
   What you expected to happen.

   **Screenshots**
   If applicable, add screenshots.

   **Environment:**
   - OS: [e.g. Windows 11]
   - PHP Version: [e.g. 8.1]
   - MySQL Version: [e.g. 8.0]
   - Browser: [e.g. Chrome 120]
   ```

### 💡 Suggesting Features

Punya ide fitur baru? Awesome!

1. **Check Roadmap** di README.md
2. **Open Feature Request** dengan template:
   ```markdown
   **Is your feature request related to a problem?**
   A clear description of what the problem is.

   **Describe the solution you'd like**
   A clear description of what you want to happen.

   **Describe alternatives you've considered**
   Any alternative solutions or features you've considered.

   **Additional context**
   Add any other context or screenshots about the feature.
   ```

### 🔧 Contributing Code

Ready to code? Here's how:

1. **Fork** repository ini
2. **Clone** fork lu:
   ```bash
   git clone https://github.com/YOUR_USERNAME/simple-library-app.git
   cd simple-library-app
   ```

3. **Create Branch** baru:
   ```bash
   git checkout -b feature/amazing-feature
   # atau
   git checkout -b fix/bug-fix
   # atau
   git checkout -b docs/update-readme
   ```

4. **Make Changes** & commit:
   ```bash
   git add .
   git commit -m "feat: add amazing feature"
   ```

5. **Push** ke branch:
   ```bash
   git push origin feature/amazing-feature
   ```

6. **Open Pull Request** di GitHub

---

## 🛠️ Development Setup

### Prerequisites
- PHP >= 8.0
- MySQL >= 8.0
- Composer (optional)
- Git

### Setup Steps

1. **Clone repository:**
   ```bash
   git clone https://github.com/YOUR_USERNAME/simple-library-app.git
   cd simple-library-app
   ```

2. **Create database:**
   ```sql
   CREATE DATABASE perpus_usk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

3. **Run migration:**
   ```bash
   php scripts/migrate.php
   ```

4. **Seed demo data:**
   ```bash
   php scripts/seed_demo.php
   ```

5. **Configure web server** (Laragon/XAMPP/WAMP)

6. **Test** di browser: `http://localhost/perpustakaan`

---

## 📝 Coding Standards

### PHP Standards

#### PSR-12 Coding Style
```php
<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Example service class
 */
class ExampleService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Get all items
     * 
     * @return array
     */
    public function getAll(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM items');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
```

#### Key Rules
- ✅ **Use strict types** - `declare(strict_types=1);`
- ✅ **Type hints** - Always use type hints for parameters & return types
- ✅ **DocBlocks** - Add PHPDoc for functions
- ✅ **Naming** - camelCase for variables/functions, PascalCase for classes
- ✅ **Indentation** - 4 spaces (no tabs)
- ✅ **Line length** - Max 120 characters

### Security Standards

#### Always Sanitize Input
```php
// ❌ BAD
echo $_POST['name'];

// ✅ GOOD
echo sanitize($_POST['name']);
```

#### Always Use Prepared Statements
```php
// ❌ BAD
$query = "SELECT * FROM users WHERE id = " . $_GET['id'];

// ✅ GOOD
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$_GET['id']]);
```

#### Always Use CSRF Tokens
```php
// ✅ In form
<input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">

// ✅ In handler
if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    die('Invalid CSRF token');
}
```

### Frontend Standards

#### Tailwind CSS Classes
```html
<!-- ✅ Use utility classes -->
<div class="px-6 py-4 bg-white rounded-lg shadow-md">
    <h2 class="text-xl font-bold text-slate-800">Title</h2>
</div>

<!-- ❌ Don't use inline styles -->
<div style="padding: 24px; background: white;">
    <h2 style="font-size: 20px; font-weight: bold;">Title</h2>
</div>
```

#### JavaScript
```javascript
// ✅ Use modern ES6+
const handleClick = (e) => {
    e.preventDefault();
    console.log('Button clicked');
};

// ✅ Use event delegation
document.body.addEventListener('click', (e) => {
    const button = e.target.closest('.my-btn');
    if (!button) return;
    handleClick(e);
});

// ❌ Don't use jQuery (except for DataTables)
$('.my-btn').click(function() { ... });
```

---

## 📦 Commit Guidelines

### Commit Message Format
```
<type>(<scope>): <subject>

<body>

<footer>
```

### Types
- **feat:** New feature
- **fix:** Bug fix
- **docs:** Documentation changes
- **style:** Code style changes (formatting, no logic change)
- **refactor:** Code refactoring
- **test:** Adding tests
- **chore:** Build process or auxiliary tool changes

### Examples
```bash
# Feature
git commit -m "feat(users): add delete user confirmation modal"

# Bug fix
git commit -m "fix(loans): calculate fine amount correctly for overdue loans"

# Documentation
git commit -m "docs(readme): update installation instructions"

# Style
git commit -m "style(dashboard): improve gradient card spacing"

# Refactor
git commit -m "refactor(services): extract loan logic to service layer"
```

### Good Commit Messages
- ✅ Use imperative mood ("add" not "added" or "adds")
- ✅ First line under 50 characters
- ✅ Capitalize first letter
- ✅ No period at the end
- ✅ Separate body with blank line

```bash
# ✅ GOOD
feat(auth): add password reset functionality

Implement password reset via email with secure token.
Token expires after 1 hour. Includes email template
and validation.

Closes #123

# ❌ BAD
added password reset
```

---

## 🔀 Pull Request Process

### Before Submitting

1. **Test Your Changes**
   ```bash
   # Check PHP syntax
   php -l your-file.php
   
   # Test in browser
   http://localhost/perpustakaan
   ```

2. **Update Documentation**
   - Update README.md if needed
   - Update CHANGELOG.md
   - Add PHPDoc comments

3. **Check Code Style**
   - Follow PSR-12
   - Use proper indentation
   - Remove debug code

### PR Template
```markdown
## Description
Brief description of what this PR does.

## Type of Change
- [ ] Bug fix (non-breaking change which fixes an issue)
- [ ] New feature (non-breaking change which adds functionality)
- [ ] Breaking change (fix or feature that would cause existing functionality to not work as expected)
- [ ] Documentation update

## How Has This Been Tested?
Describe the tests you ran and how to reproduce.

## Checklist
- [ ] My code follows the style guidelines
- [ ] I have performed a self-review
- [ ] I have commented my code where needed
- [ ] I have updated the documentation
- [ ] My changes generate no new warnings
- [ ] I have tested this works correctly

## Screenshots (if applicable)
Add screenshots to help explain your changes.

## Related Issues
Closes #(issue number)
```

### Review Process

1. **Automated Checks** (if configured)
   - PHP Syntax check
   - Code style check

2. **Code Review**
   - Maintainer will review your code
   - Address any feedback

3. **Testing**
   - Functionality testing
   - Cross-browser testing

4. **Merge**
   - Once approved, PR will be merged
   - Your contribution will be credited!

---

## 🎯 Development Tips

### Debugging
```php
// Use error_log() instead of var_dump()
error_log(print_r($data, true));

// Enable error reporting in development
ini_set('display_errors', '1');
error_reporting(E_ALL);
```

### Database Queries
```php
// Always use prepared statements
$stmt = $pdo->prepare('SELECT * FROM users WHERE role = ?');
$stmt->execute(['petugas']);

// Use JOIN instead of multiple queries
$sql = "
    SELECT br.*, u.name, b.title 
    FROM borrow_requests br
    JOIN users u ON br.user_id = u.id
    JOIN books b ON br.book_id = b.id
";
```

### Testing Tips
- Test with **multiple users** (petugas & pengunjung)
- Test **edge cases** (empty data, null values)
- Test on **different browsers** (Chrome, Firefox, Safari)
- Test **responsive design** (mobile, tablet, desktop)

---

## 🏆 Recognition

Contributors will be recognized in:
- README.md contributors section
- CHANGELOG.md for their contributions
- GitHub contributors page

---

## 📞 Questions?

Punya pertanyaan? Contact us:
- **GitHub Issues** - For bugs & features
- **Email** - your.email@example.com
- **Discord** - Coming soon!

---

## 📄 License

By contributing, you agree that your contributions will be licensed under the MIT License.

---

<div align="center">

**Thank you for contributing! 🎉**

Made with ❤️ by the Simple Library Web App community

</div>
