# Zion Light
A PHP framework, based on MRD (Model Route Display), an extension of the MVC Model for both web and API server


## Installation
It supports composer installation, with link:
```
composer create-project --prefer-dist vilshub/zionlight-web yourProjectName dev-master
```

### Quick guide
- After installation, you can start server from CLI with (CD into the project root directory):
  
  ```
  php zlight shine:@3000
  ```
- For more of CLI command, execute:
  
  ```
  php zlight
  ```

  ![Zion light commands](https://i.imgur.com/E8WpQKs.png)

## Features ##
Aside from the conventional features which backend frameworks have, zlight has the following features:

- Partial routing definition for contents (Not API)
- Plug and socket algorithm for extending layout. (No templating, just plain HTML)
- Plain SQL Schema builder, and plain SQL query executor. (No ORM, only SQL skills required)
- Queries Bank. All queries for a particular model gets stored in a single bank file for easy management
- Table data export and import, via CLI
- Project initialization wizard (Via CLI). Used when creating project, or when setting up a cloned project
- And more....

## Documentation ##

Read it at [docs.vilshub.net/zlw](https://docs.vilshub.net/zlw/). The pages are in this repository too, under [doc](doc/README.md).