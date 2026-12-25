# AI Agent Guidance: Generating "Direction" Project CSVs

This document provides the technical specifications and conceptual context required for an AI agent to generate valid project data for the **Direction** application.

---

## 1. System Overview & Logic
"Direction" is a strategic alignment and consensus-tracking tool. It uses a **modified Delphi method** to identify where a group is in agreement versus where they are diverged.

### Core Mathematical Concepts
- **Rating Scale**: All questions are rated on a **-2 to 2** scale (5 points).
  - `-2`: Strong Left
  - `0`: Neutral/Center
  - `2`: Strong Right
- **Certainty Weighting**: Respondents can optionally be asked for their "Certainty" (1-3).
  - `1`: Gut Feel (Low weight)
  - `3`: Highly Confident (High weight)
  - The system calculates a **Weighted Mean** based on these weights, giving more "gravity" to experts or confident team members.
- **Consensus Score (0-100%)**: Derived from the **Standard Deviation (SD)** of responses.
  - A low SD (everyone rated similarly) results in a high Consensus Score.
  - A high SD (diverged group) results in a low Consensus Score.
- **Delta/Longitudinal Tracking**: The system tracks shifts in Consensus and Mean between "Waves" to see if a group is moving towards alignment over time.

---

## 2. CSV Schema Specifications

You must generate **three separate CSV files** to initialize a project. All headers are case-insensitive.

### A. Profiles CSV (`profiles.csv`)
Defines demographic or categorizing questions shown before the rating survey.
- **`id`**: Unique short identifier (e.g., `DEPT`, `ROLE`).
- **`question`**: The full text of the question.
- **`options`**: Pipe-separated values (e.g., `Sales|Marketing|Product`).

### B. Ratings CSV (`ratings.csv`)
Defines the specific statements respondents will rate.
- **`id`**: Unique short identifier (e.g., `R_AGILITY`, `R_RISK`). **Crucial**: This is referenced by the Matrices CSV.
- **`question`**: The strategic statement or question.
- **`left_label`**: The concept for the -2 end of the scale.
- **`right_label`**: The concept for the +2 end of the scale.
- **`include_certainty`**: `true` or `false`.

### C. Matrices CSV (`matrices.csv`)
Defines how two Rating Questions map against each other to form a 2D quadrant view.
- **`matrix_name`**: Title of the 2D chart.
- **`x_axis_id`**: Must match an `id` from `ratings.csv`.
- **`y_axis_id`**: Must match an `id` from `ratings.csv`.
- **`matrix_desc`**: (Optional) Description of the visualization.
- **`quad_tl`**, **`quad_tr`**, **`quad_bl`**, **`quad_br`**: (Optional) Custom names for the four quadrants.

---

## 3. Instructions for the Agent

When asked to "Create a Direction project CSV set" for a specific business scenario:

1.  **Identify the Core Tension**: Determine which opposing strategic concepts (e.g. Speed vs. Quality) are most relevant to the user's scenario.
2.  **Generate Ratings**: Create 4-8 rating questions that represent these tensions.
3.  **Define Matrices**: Select pairs of ratings that, when crossed, reveal unique strategic insights (e.g. Innovation vs. Risk Tolerance).
4.  **Create Profiles**: Add 2-3 profiling questions (e.g. Seniority, Department) to allow for filtered data analysis.
5.  **Strict CSV Formatting**: 
    - You **must** wrap all text fields (questions, labels, descriptions) in **double quotes** (e.g., `"How, or why, is this?"`).
    - This is critical because strategic questions often contain commas, which break the CSV structure if not quoted.
6.  **Output Format**: Provide the three CSVs in code blocks clearly labeled `profiles.csv`, `ratings.csv`, and `matrices.csv`.
