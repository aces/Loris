# Timepoints

## Overview
**Timepoints** are a list of possible instances in time where a candidate can visit or contact a site with the purpose of undergoing any form of data collection.

**Timepoint** and **Visit** are terms used interchangeably in LORIS (the preferred term is **Timepoint**). **Timepoints** are defined in the `Visit_Windows` and `visit` tables of the database as well as the `<visitLabel>` tags in the `config.xml`.

## Adding Timepoint Options

### Front End
 _not yet available_

### SQL

The `Visit_Windows` table lists the timepoints in the study and adds some study-specific age ranges defined for each timepoint. This table must be populated with visit labels for the proper functioning of LORIS. To populate the table with visit labels insert study-specific information as follows:

```sql
INSERT INTO Visit_Windows (Visit_label,  WindowMinDays, WindowMaxDays, OptimumMinDays, OptimumMaxDays, WindowMidpointDays) VALUES ('V1', 0, 100, 40, 60, 50);
```

If age is not a critical factor in study timepoint scheduling, define `Min` and `Max` values as `NULL`.

> In event where the timepoints are already defined in the `config.xml` (see *Interaction With Loris* section below), run `tools/single_use/populate_visit_windows.php` to automatically import the visit labels into the `Visit_Windows` table.

The `visit` table lists all the timepoints. This table must be populated with visit labels for the proper functioning of LORIS. To populate with timepoints insert information as follows:

```sql
INSERT INTO visit (VisitName,VisitLabel) VALUES ('V1','V1');
```

### API
_not yet available. See [API documentation](../../99_Developers/LORIS-REST-API-0.0.3-dev.md) for latest additions_
 
## Interaction With LORIS

### Visit Windows

The **Within Optimal** and **Within Permitted** columns in the Instrument
List and individual instrument pages indicate whether a candidate's age
at the visit falls within the age ranges defined in the `Visit_Windows`
table.

Both columns are displayed when at least one of the four age range
boundaries is defined, independently of the Supplemental Session Statuses
configuration. If all four boundaries are `NULL`, both columns are hidden.

The possible values are:

| Status | Description |
| --- | --- |
| Yes | The candidate's age at the visit is within the defined range, including its boundaries. |
| No | The candidate's age at the visit is outside the defined range. |
| Undefined | One or both boundaries of the range are missing, or the candidate's age at the visit cannot be calculated. |
| Invalid | The minimum boundary is greater than the maximum boundary. |

The optimal and permitted ranges are evaluated independently.
Invalid ranges are highlighted in red.

### Cohorts
 **Timepoints** should be assigned to cohorts in order to be able to create timepoints for candidates. This association should be defined in the `visit_project_cohort_rel` table of the database.
