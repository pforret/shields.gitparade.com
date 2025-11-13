# GitParade Shields

* on https://shield.gitparade.com: any visitor can enter a URL of a repo (GitHub, GitLab, ...)
* if the user enters 'https://github.com/USER/REPO.git', they are redirected to https://shield.gitparade.com/github/USER/REPO
* on that page, first the repo metadata of the repo is investigated, and in function of the type of repo, different type of shields.io shields are suggested


## Git Host

### GitHub

* if the URL is a GitHub URL
```markdown
![GitHub Repo stars](https://img.shields.io/github/stars/pforret/bashew)

![GitHub commit activity](https://img.shields.io/github/commit-activity/m/pforret/glennr-unifi)

![GitHub last commit](https://img.shields.io/github/last-commit/pforret/glennr-unifi)

![GitHub top language](https://img.shields.io/github/languages/top/pforret/bashew)

![GitHub contributors](https://img.shields.io/github/contributors/pforret/bashew) <!-- only if # contributors > 2 -->
![GitHub License](https://img.shields.io/github/license/pforret/bashew)
```

when there are active actions
```md
![GitHub Actions Workflow Status](https://img.shields.io/github/actions/workflow/status/pforret/glennr-unifi/daily.yml)
![](https://github.com/caddyserver/caddy/actions/workflows/ci.yml/badge.svg)
```

### GitLab

* not yet implemented

### Gitea

* not yet implemented

### BitBucket

* not yet implemented

## PHP repo

### Conditions
* there is a composer.json file in the root
* the main language is PHP

### Suggestions

```md
![Packagist Downloads](https://img.shields.io/packagist/dt/pforret/pf_pageparser)
![Packagist Stars](https://img.shields.io/packagist/stars/pforret/pf_pageparser)
![Packagist Version](https://img.shields.io/packagist/v/pforret/pf_pageinfo)
```

## NPM repo

### Conditions
* there is a package.json file in the root
* the main language is Typescript/Javascript

### Suggestions

```md
![JSR Version](https://jsr.io/badges/@openai/openai)
![NPM Stable](https://img.shields.io/npm/v/openai.svg?label=npm%20(stable))
```

## Golang repo

### Conditions
* there is a package.json file in the root
* the main language is Typescript

### Suggestions

```md
![JSR Version](https://jsr.io/badges/@openai/openai)
![NPM Stable](https://img.shields.io/npm/v/openai.svg?label=npm%20(stable))
```
