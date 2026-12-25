# Deployment

A push to `dev` tests, versions, and deploys Spark to Titan through `.github/workflows/deploy.yml` and `deploy.php`.

## Overview

The deploy key is stored in GitHub, so a leak must not give control of the server. The workflow logs in to Titan as `spark-deploy`, which has no Docker access. It can run one command as root, `/usr/local/sbin/spark-release`, which performs a fixed list of operations in the Spark containers.

| File                             | Purpose                                                                  |
| -------------------------------- | ------------------------------------------------------------------------ |
| `ops/titan/spark-release`        | The operations a deploy may perform                                      |
| `ops/titan/setup-deploy-user.sh` | Creates the account, installs the command, and changes who owns releases |
| `deploy.php`                     | The deploy steps                                                         |

A deploy never updates `spark-release` on Titan. After changing it, run the `install` step again, with the same public key, from the branch that changes it. Do this before merging.

## Setup

Follow the steps in order.

### 1. Prepare Titan

On your own computer, create a key and copy the public half:

```bash
ssh-keygen -t ed25519 -N '' -C spark-deploy -f ~/.ssh/spark-deploy
cat ~/.ssh/spark-deploy.pub
```

On Titan:

```bash
git clone --depth 1 -b dev https://github.com/cronxco/spark.git ~/spark-setup
sudo ~/spark-setup/ops/titan/setup-deploy-user.sh install '<public key>'
```

This also remounts `/srv/spark` and `/srv/caddy` with `nosuid,nodev` and adds both to `/etc/fstab`. Without that, code in a container could leave a program that gives the deploy account root on the host. Keep the host key line it prints for step 2.

### 2. Switch to the new account

In the repository's settings, open the `titan` environment and limit it to the `dev` branch. Then, on your own computer:

```bash
gh secret set PRIVATE_KEY --repo cronxco/spark --env titan < ~/.ssh/spark-deploy
gh variable set DEV_DEPLOYER_USER --repo cronxco/spark --env titan --body spark-deploy
gh variable set TITAN_KNOWN_HOSTS --repo cronxco/spark --env titan --body '[<host>]:<port> ssh-ed25519 <key>'
```

Environment values override repository values with the same name. On Titan:

```bash
sudo ~/spark-setup/ops/titan/setup-deploy-user.sh switch
```

Re-run the **Deploy to Dev** job of the latest Deployer run. Its log should show `DEPLOYER_USER: spark-deploy`.

### 3. Remove the old key

Do this only after a deploy as `spark-deploy` has succeeded. On Titan, match the key the old deploys used to a line in `authorized_keys`, and delete that line:

```bash
sudo journalctl -u ssh --since '7 days ago' | grep 'Accepted publickey for will'
ssh-keygen -lf ~/.ssh/authorized_keys
```

For `sudo`, Titan also accepts a forwarded SSH key that is listed in the user's `authorized_keys`, so an old key there gives full root. Check that no other file lists it:

```bash
sudo grep -rn ssh_agent /etc/pam.d
```

Then delete the old secret and your copy of the new key:

```bash
gh secret delete PRIVATE_KEY --repo cronxco/spark
rm ~/.ssh/spark-deploy
```

If GitHub answers 404, the old secret belongs to the organisation. Check which other repositories use it before deleting it there.

The `deploy-prod` job uses the same old secret. Give it an environment of its own before deploying `main` again.

## Changing settings

Spark's settings are in `/srv/spark-secrets/app.env` on Titan, which only root can read. Docker reads the file as root, so keep it out of `/srv/spark`, where the deploy account or a container could replace it with a link to another file.

After editing it:

1. Deploy the `spark` stack in Komodo, which recreates the containers with the new values.
2. Re-run the **Deploy to Dev** job, because each release caches its configuration.

## Limits

- The key can still deploy any code to Spark, and that code can read Spark's settings and database.
- The account has a normal shell on Titan, so it can reach whatever Titan can reach. The Tailscale policy must not let servers log in to each other as root.
