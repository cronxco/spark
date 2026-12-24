# Deployment

A push to `dev` tests, versions, and deploys Spark to Titan through `.github/workflows/deploy.yml` and `deploy.php`.

## Overview

The deploy key is stored in GitHub, so a leak must not give control of the server. The workflow logs in to Titan as `spark-deploy`, which has no Docker access. It can run one command as root, `/usr/local/sbin/spark-release`, which performs a fixed list of operations in the Spark containers.

| File                             | Purpose                                                                  |
| -------------------------------- | ------------------------------------------------------------------------ |
| `ops/titan/spark-release`        | The operations a deploy may perform                                      |
| `ops/titan/setup-deploy-user.sh` | Creates the account, installs the command, and changes who owns releases |
| `deploy.php`                     | The deploy steps                                                         |

A deploy never updates `spark-release` on Titan. After changing it, run the `install` step again before merging.

## Setup

Follow the steps in order. Deploys keep working after each one.

### 1. Prepare Titan, before merging

On your own computer, create a key and copy the public half:

```bash
ssh-keygen -t ed25519 -N '' -C spark-deploy -f ~/.ssh/spark-deploy
cat ~/.ssh/spark-deploy.pub
```

On Titan, with the branch that contains these files:

```bash
git clone --depth 1 -b <branch> https://github.com/cronxco/spark.git ~/spark-setup
sudo ~/spark-setup/ops/titan/setup-deploy-user.sh install '<public key>'
```

This also remounts `/srv/spark` and `/srv/caddy` with `nosuid,nodev` and adds both to `/etc/fstab`. Without that, code in a container could leave a program that gives the deploy account root on the host. Keep the host key line it prints for step 3.

### 2. Merge

The next deploy still logs in as the old user, but through `spark-release`. Check that it succeeds before continuing.

### 3. Switch to the new account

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

To go back, delete the three environment values and run the script with `rollback`.

### 4. Remove the old key

Do this only after a deploy as `spark-deploy` has succeeded. On Titan, match the key the old deploys used to a line in `authorized_keys`, and delete that line:

```bash
sudo journalctl -u ssh --since '7 days ago' | grep 'Accepted publickey for will'
ssh-keygen -lf ~/.ssh/authorized_keys
```

Then delete the old secret and your copy of the new key:

```bash
gh secret delete PRIVATE_KEY --repo cronxco/spark
rm ~/.ssh/spark-deploy
```

The `deploy-prod` job uses the same repository secret. Give it an environment of its own before deploying `main` again.

## Limits

- The key can still deploy any code to Spark, and that code can read Spark's `.env` and database.
- The account has a normal shell on Titan, so it can reach whatever Titan can reach. The Tailscale policy must not let servers log in to each other as root.
- Docker reads `/srv/spark/shared/.env` as root when it recreates the containers. Deployed code could replace that file with a link to another file on Titan.
