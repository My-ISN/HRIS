# Git Branching Strategy

## Link Repository

#### [https://github.com/lyraeth-bl/bl-e-school](bl_e_school)

## Main Branch Structure

- `main` : production / release
- `dev` : development

---

## Temporary Branch Structure

- `fix/<bug_name>` : branch khusus fix bug
- `feature/<feature_name>` : branch khusus untuk feature
- `hotfix/<bug_name_prod>` : branch khusus fix bug yang ada di production

---

# Flow Fix Bug / Feature di Dev

### 1️⃣ Pindah ke branch dev

```bash
git checkout dev
```

### 2️⃣ Ambil update terbaru dari origin

```bash
git pull origin dev
```

### 3️⃣ Buat branch baru dari dev

```bash
git checkout -b fix/<bug_name>
```

### 4️⃣ Setelah bug fix → commit

```bash
git commit -m "fix: <bug_name>"
```

### 5️⃣ Balik ke dev

```bash
git checkout dev
```

### 6️⃣ Merge branch fix ke dev

```bash
git merge fix/<bug_name>
```

### 7️⃣ Push ke origin/dev

```bash
git push origin dev
```

### 8️⃣ Hapus temporary branch

```bash
git branch -d fix/<bug_name>
```

---

## ⚠️ Note

- `hotfix` dan `feature` caranya sama.
- Bedanya:
    - `hotfix` ambil dari `main`
    - `feature` ambil dari `dev`

---

# Workflow Harian (Dev)

### Pastikan di branch dev

```bash
git checkout dev
```

### Commit perubahan

```bash
git commit -m "feat: add product flavors"
```

### Push ke origin/dev

```bash
git push origin dev
```

---

# Release ke Production

### 1️⃣ Pindah ke main

```bash
git checkout main
```

### 2️⃣ Update branch main

```bash
git pull origin main
```

### 3️⃣ Merge dev ke main

```bash
git merge dev
```

---

# Buat Tag Release

```bash
git tag -a v0.2.0 -m "Release v0.2.0"
```

---

# Push Main + Tag

```bash
git push origin main --tags
```