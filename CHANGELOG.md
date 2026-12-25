# Changelog

## 1.0.1

- Tests now run the shared test vectors of the [makani](https://github.com/taza-ae/makani) library
  (`tests/data/vectors.json`): 303 points worked out by PROJ, plus parsing, MGRS and link cases.
- `Makani::parse` treats every Unicode space (thin space, narrow no-break space and the like) as a separator, as the
  JavaScript library does. Before, only the ASCII spaces and the no-break space were accepted.
- README, licence notice, citation file.

## 1.0.0

- First release: `decode`, `decodeAll`, `encode`, `toMgrs`, `fromMgrs`, parsing and link helpers.
